<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExchangeRequest;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\SkillListing;
use App\Services\ExchangeService;
use Illuminate\Http\Request;

class ExchangeController extends Controller
{
    private const WITH = ['listing.skill', 'requester', 'recipient', 'offeredSkill'];

    public function __construct(private ExchangeService $exchanges) {}

    /** Exchange Requests: pending incoming + outgoing. */
    public function requests(Request $request)
    {
        $user = $request->user();

        return view('dashboard.exchanges.requests', [
            'incoming' => $user->receivedExchanges()->where('status', Exchange::PENDING)->with(self::WITH)->latest()->get(),
            'outgoing' => $user->sentExchanges()->where('status', Exchange::PENDING)->with(self::WITH)->latest()->get(),
        ]);
    }

    /** Active Exchanges, plus history (completed / rejected / cancelled). */
    public function active(Request $request)
    {
        $user = $request->user();

        return view('dashboard.exchanges.active', [
            'active' => $user->exchanges()->where('status', Exchange::ACTIVE)->with(self::WITH)
                ->withCount(['sessions as upcoming_count' => fn ($q) => $q
                    ->where('status', ExchangeSession::SCHEDULED)->where('scheduled_at', '>=', now())])
                ->latest('started_at')->get(),
            'history' => $user->exchanges()->whereIn('status', [Exchange::COMPLETED, Exchange::REJECTED, Exchange::CANCELLED])
                ->with(self::WITH)->latest('updated_at')->take(20)->get(),
        ]);
    }

    public function show(Request $request, Exchange $exchange)
    {
        $this->authorize('view', $exchange);
        $me = $request->user();
        if (! $exchange->isParticipant($me)) {
            return redirect()->route('admin.exchanges.show', $exchange);
        }

        $exchange->load([...self::WITH, 'sessions.skill', 'sessions.creditRequest', 'sessions.teacher', 'reviews']);
        $exchange->sessions->each->setRelation('exchange', $exchange); // used by ExchangeSessionPolicy

        return view('dashboard.exchanges.show', [
            'exchange' => $exchange,
            'partner' => $exchange->otherParticipant($me),
            'myReview' => $exchange->reviews->firstWhere('reviewer_id', $me->id),
            'theirReview' => $exchange->reviews->firstWhere('reviewee_id', $me->id),
            'skills' => collect([$exchange->listing->skill, $exchange->offeredSkill])->filter()->unique('id')->values(),
            'unread' => $exchange->messages()->where('sender_id', '!=', $me->id)->whereNull('read_at')->count(),
            'messageCount' => $exchange->messages()->count(),
        ]);
    }

    public function store(StoreExchangeRequest $request, SkillListing $listing)
    {
        $exchange = $this->exchanges->request($request->user(), $listing, $request->validated());

        return redirect()->route('exchanges.show', $exchange)
            ->with('success', 'Exchange request sent to '.$exchange->recipient->name.'.');
    }

    public function accept(Exchange $exchange)
    {
        $this->authorize('respond', $exchange);
        $this->exchanges->accept($exchange);

        return redirect()->route('exchanges.show', $exchange)
            ->with('success', 'Request accepted — the exchange is now active. Schedule your first session!');
    }

    public function reject(Exchange $exchange)
    {
        $this->authorize('respond', $exchange);
        $this->exchanges->reject($exchange);

        return redirect()->route('exchanges.requests')->with('success', 'Request declined.');
    }

    public function complete(Request $request, Exchange $exchange)
    {
        $this->authorize('complete', $exchange);
        $this->exchanges->complete($exchange, $request->user());

        return redirect()->route('exchanges.show', $exchange)->with('success', 'Exchange completed. You can now leave a review.');
    }

    public function cancel(Request $request, Exchange $exchange)
    {
        $this->authorize('cancel', $exchange);
        $this->exchanges->cancel($exchange, $request->user());

        return redirect()->route('exchanges.show', $exchange)->with('success', 'Exchange cancelled.');
    }
}
