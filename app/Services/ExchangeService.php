<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Message;
use App\Models\Review;
use App\Models\SkillListing;
use App\Models\User;
use App\Notifications\ExchangeRequested;
use App\Notifications\ExchangeResponded;
use App\Notifications\ExchangeStatusChanged;
use App\Notifications\NewMessage;
use App\Notifications\SessionScheduled;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Business rules for the exchange workflow. Authorization is done by ExchangePolicy. */
class ExchangeService
{
    public function __construct(private CreditService $credits) {}

    public function request(User $requester, SkillListing $listing, array $data): Exchange
    {
        if ($listing->user_id === $requester->id) {
            throw ValidationException::withMessages(['listing' => 'You cannot request your own listing.']);
        }
        if (! $listing->isActive()) {
            throw ValidationException::withMessages(['listing' => 'This listing is no longer accepting requests.']);
        }
        $open = $listing->exchanges()
            ->where('requester_id', $requester->id)
            ->whereIn('status', [Exchange::PENDING, Exchange::ACTIVE])
            ->exists();
        if ($open) {
            throw ValidationException::withMessages(['listing' => 'You already have an open exchange for this listing.']);
        }

        $exchange = DB::transaction(fn () => Exchange::create([
            'listing_id' => $listing->id,
            'requester_id' => $requester->id,
            'recipient_id' => $listing->user_id,
            'offered_skill_id' => $data['offered_skill_id'],
            'message' => $data['message'] ?? null,
            'status' => Exchange::PENDING,
        ]));

        $exchange->load(['requester', 'recipient', 'listing']);
        $exchange->recipient->notify(new ExchangeRequested($exchange));

        return $exchange;
    }

    public function accept(Exchange $exchange): Exchange
    {
        $this->ensureStatus($exchange, Exchange::PENDING);
        $exchange->update(['status' => Exchange::ACTIVE, 'started_at' => now()]);
        $exchange->requester->notify(new ExchangeResponded($exchange));

        return $exchange;
    }

    public function reject(Exchange $exchange): Exchange
    {
        $this->ensureStatus($exchange, Exchange::PENDING);
        $exchange->update(['status' => Exchange::REJECTED]);
        $exchange->requester->notify(new ExchangeResponded($exchange));

        return $exchange;
    }

    public function complete(Exchange $exchange, User $actor): Exchange
    {
        $this->ensureStatus($exchange, Exchange::ACTIVE);

        DB::transaction(function () use ($exchange) {
            $exchange->update(['status' => Exchange::COMPLETED, 'completed_at' => now()]);
            $exchange->sessions()->where('status', ExchangeSession::SCHEDULED)
                ->where('scheduled_at', '<', now())->update(['status' => ExchangeSession::COMPLETED]);
        });
        $exchange->otherParticipant($actor)->notify(new ExchangeStatusChanged($exchange, $actor));

        return $exchange;
    }

    public function cancel(Exchange $exchange, User $actor): Exchange
    {
        $this->ensureStatus($exchange, Exchange::PENDING, Exchange::ACTIVE);

        DB::transaction(function () use ($exchange) {
            $exchange->update(['status' => Exchange::CANCELLED]);
            $sessions = $exchange->sessions()->where('status', ExchangeSession::SCHEDULED)
                ->lockForUpdate()->get();
            foreach ($sessions as $session) {
                $this->credits->refundLearningSession($session);
                $session->update(['status' => ExchangeSession::CANCELLED]);
            }
        });
        $exchange->otherParticipant($actor)->notify(new ExchangeStatusChanged($exchange, $actor));

        return $exchange;
    }

    public function scheduleSession(Exchange $exchange, User $actor, array $data): ExchangeSession
    {
        $role = $data['session_role'];
        unset($data['session_role']);

        $session = DB::transaction(function () use ($exchange, $actor, $data, $role) {
            $lockedExchange = Exchange::query()->lockForUpdate()->findOrFail($exchange->id);
            $this->ensureStatus($lockedExchange, Exchange::ACTIVE);
            $other = $lockedExchange->otherParticipant($actor);
            $teacher = $role === 'teaching' ? $actor : $other;
            $learner = $role === 'learning' ? $actor : $other;
            $session = $lockedExchange->sessions()->create($data + [
                'status' => ExchangeSession::SCHEDULED,
                'teacher_id' => $teacher->id,
                'learner_id' => $learner->id,
            ]);
            $this->credits->chargeLearningSession($learner, $session);

            return $session->load('exchange');
        });
        $exchange->otherParticipant($actor)->notify(new SessionScheduled($session));

        return $session;
    }

    public function updateSession(ExchangeSession $session, User $actor, array $data): ExchangeSession
    {
        $role = $data['session_role'] ?? null;
        unset($data['session_role']);

        $session = DB::transaction(function () use ($session, $actor, $data, $role) {
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            if (! $session->teacher_id && $role) {
                $other = $session->exchange->otherParticipant($actor);
                $teacher = $role === 'teaching' ? $actor : $other;
                $learner = $role === 'learning' ? $actor : $other;
                $session->update(['teacher_id' => $teacher->id, 'learner_id' => $learner->id]);
                $this->credits->chargeLearningSession($learner, $session);
            }
            $session->update($data);

            return $session->load('exchange');
        });
        $session->exchange->otherParticipant($actor)->notify(new SessionScheduled($session, updated: true));

        return $session;
    }

    public function cancelSession(ExchangeSession $session): void
    {
        DB::transaction(function () use ($session) {
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureSessionStatus($session, ExchangeSession::SCHEDULED);
            $this->credits->refundLearningSession($session);
            $session->update(['status' => ExchangeSession::CANCELLED]);
        });
    }

    public function completeSession(ExchangeSession $session): void
    {
        DB::transaction(function () use ($session) {
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureSessionStatus($session, ExchangeSession::SCHEDULED);
            $session->update(['status' => ExchangeSession::COMPLETED]);
        });
    }

    public function sendMessage(Exchange $exchange, User $sender, string $body): Message
    {
        if ($exchange->hasStatus(Exchange::REJECTED, Exchange::CANCELLED)) {
            throw ValidationException::withMessages(['message' => 'This exchange is closed for new messages.']);
        }

        $message = $exchange->messages()->create(['sender_id' => $sender->id, 'message' => $body]);
        $message->setRelation('sender', $sender);
        $exchange->otherParticipant($sender)->notify(new NewMessage($message));

        return $message;
    }

    public function markMessagesRead(Exchange $exchange, User $reader): void
    {
        $exchange->messages()->where('sender_id', '!=', $reader->id)->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function review(Exchange $exchange, User $reviewer, array $data): Review
    {
        $this->ensureStatus($exchange, Exchange::COMPLETED);
        $reviewee = $exchange->otherParticipant($reviewer);

        $exists = $exchange->reviews()->where('reviewer_id', $reviewer->id)
            ->where('reviewee_id', $reviewee->id)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['rating' => 'You have already reviewed this exchange.']);
        }

        return $exchange->reviews()->create([
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);
    }

    private function ensureStatus(Exchange $exchange, string ...$allowed): void
    {
        if (! $exchange->hasStatus(...$allowed)) {
            throw ValidationException::withMessages([
                'status' => 'This action is not available while the exchange is '.$exchange->status.'.',
            ]);
        }
    }

    private function ensureSessionStatus(ExchangeSession $session, string ...$allowed): void
    {
        if (! in_array($session->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'This action is not available while the session is '.$session->status.'.',
            ]);
        }
    }
}
