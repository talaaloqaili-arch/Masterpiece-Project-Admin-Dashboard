<?php

namespace App\Services;

use App\Models\CreditRequest;
use App\Models\CreditTransaction;
use App\Models\ExchangeSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditService
{
    public function balance(User $user): int
    {
        $ledgerBalance = CreditTransaction::where('user_id', $user->id)->sum('amount');
        $pendingCredits = CreditRequest::where('user_id', $user->id)
            ->where('status', CreditRequest::PENDING)->count();

        return (int) $ledgerBalance + $pendingCredits;
    }

    public function grantSignupBonus(User $user): CreditTransaction
    {
        return DB::transaction(function () use ($user) {
            User::query()->lockForUpdate()->findOrFail($user->id);

            $existing = CreditTransaction::where('user_id', $user->id)
                ->where('type', CreditTransaction::SIGNUP_BONUS)->first();

            if ($existing) {
                return $existing;
            }

            return CreditTransaction::create([
                'user_id' => $user->id,
                'amount' => 1,
                'type' => CreditTransaction::SIGNUP_BONUS,
                'description' => 'Welcome credit',
            ]);
        });
    }

    public function chargeLearningSession(User $learner, ExchangeSession $session): void
    {
        $lockedLearner = User::query()->lockForUpdate()->findOrFail($learner->id);

        $alreadyCharged = CreditTransaction::where('exchange_session_id', $session->id)
            ->where('type', CreditTransaction::LEARNING_CHARGE)->exists();
        if ($alreadyCharged) {
            return;
        }

        if ($this->balance($lockedLearner) < 1) {
            throw ValidationException::withMessages([
                'credits' => 'You need at least 1 available credit to schedule a learning session.',
            ]);
        }

        CreditTransaction::create([
            'user_id' => $lockedLearner->id,
            'exchange_session_id' => $session->id,
            'amount' => -1,
            'type' => CreditTransaction::LEARNING_CHARGE,
            'description' => 'Learning session scheduled',
        ]);
    }

    public function refundLearningSession(ExchangeSession $session): void
    {
        if (! $session->learner_id) {
            return;
        }

        $learner = User::query()->lockForUpdate()->findOrFail($session->learner_id);
        $charged = CreditTransaction::where('exchange_session_id', $session->id)
            ->where('type', CreditTransaction::LEARNING_CHARGE)->exists();
        $alreadyRefunded = CreditTransaction::where('exchange_session_id', $session->id)
            ->where('type', CreditTransaction::LEARNING_REFUND)->exists();

        if (! $charged || $alreadyRefunded) {
            return;
        }

        CreditTransaction::create([
            'user_id' => $learner->id,
            'exchange_session_id' => $session->id,
            'amount' => 1,
            'type' => CreditTransaction::LEARNING_REFUND,
            'description' => 'Learning session cancelled before completion',
        ]);
    }

    public function requestTeachingCredit(User $teacher, ExchangeSession $session): CreditRequest
    {
        return DB::transaction(function () use ($teacher, $session) {
            $lockedSession = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            User::query()->lockForUpdate()->findOrFail($teacher->id);

            if ($lockedSession->status !== ExchangeSession::COMPLETED || $lockedSession->teacher_id !== $teacher->id) {
                throw ValidationException::withMessages([
                    'credit_request' => 'Only the teacher of a completed session can request credit.',
                ]);
            }

            if (CreditRequest::where('exchange_session_id', $lockedSession->id)->exists()) {
                throw ValidationException::withMessages([
                    'credit_request' => 'A credit request already exists for this session.',
                ]);
            }

            return CreditRequest::create([
                'user_id' => $teacher->id,
                'exchange_session_id' => $lockedSession->id,
                'type' => CreditRequest::TYPE,
                'status' => CreditRequest::PENDING,
            ]);
        });
    }

    public function reviewRequest(User $admin, CreditRequest $creditRequest, string $decision, ?string $note): CreditRequest
    {
        if (! in_array($decision, [CreditRequest::APPROVED, CreditRequest::REJECTED], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Choose whether to approve or reject this credit request.',
            ]);
        }

        return DB::transaction(function () use ($admin, $creditRequest, $decision, $note) {
            $userId = CreditRequest::query()->whereKey($creditRequest->id)->value('user_id');
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $request = CreditRequest::query()->lockForUpdate()->findOrFail($creditRequest->id);

            if ($request->status !== CreditRequest::PENDING) {
                throw ValidationException::withMessages([
                    'credit_request' => 'This credit request has already been reviewed.',
                ]);
            }

            if ($decision === CreditRequest::APPROVED) {
                if (! $request->session) {
                    throw ValidationException::withMessages([
                        'credit_request' => 'A request without its completed session cannot be approved.',
                    ]);
                }

                CreditTransaction::create([
                    'user_id' => $user->id,
                    'exchange_session_id' => $request->exchange_session_id,
                    'amount' => 1,
                    'type' => CreditTransaction::TEACHING_REWARD,
                    'description' => 'Teaching session approved',
                ]);
            }

            $request->update([
                'status' => $decision,
                'reviewed_by' => $admin->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ]);

            return $request->fresh();
        });
    }
}
