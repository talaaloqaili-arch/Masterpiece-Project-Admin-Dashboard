<?php

namespace App\Http\Controllers;

use App\Http\Requests\SessionRequest;
use App\Models\CreditRequest;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Services\CreditService;
use App\Services\ExchangeService;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __construct(private ExchangeService $exchanges, private CreditService $credits) {}

    public function index(Request $request)
    {
        $ids = $request->user()->exchanges()->pluck('id');
        $with = ['exchange.requester', 'exchange.recipient', 'exchange.listing', 'skill', 'teacher', 'creditRequest'];

        return view('dashboard.sessions', [
            'upcoming' => ExchangeSession::whereIn('exchange_id', $ids)->where('status', ExchangeSession::SCHEDULED)
                ->where('scheduled_at', '>=', now())->with($with)->orderBy('scheduled_at')->get(),
            'past' => ExchangeSession::whereIn('exchange_id', $ids)
                ->where(fn ($q) => $q->where('status', '!=', ExchangeSession::SCHEDULED)->orWhere('scheduled_at', '<', now()))
                ->with($with)->latest('scheduled_at')->take(20)->get(),
            'activeExchanges' => $request->user()->exchanges()->where('status', Exchange::ACTIVE)
                ->with(['listing.skill', 'offeredSkill', 'requester', 'recipient'])->get(),
            'creditBalance' => $this->credits->balance($request->user()),
            'pendingCreditRequests' => $request->user()->creditRequests()
                ->where('status', CreditRequest::PENDING)->count(),
        ]);
    }

    public function store(SessionRequest $request, Exchange $exchange)
    {
        $this->authorize('schedule', $exchange);
        $this->exchanges->scheduleSession($exchange, $request->user(), $this->payload($request, $exchange));

        return redirect()->to(route('exchanges.show', $exchange).'#sessions')->with('success', 'Session scheduled.');
    }

    public function update(SessionRequest $request, ExchangeSession $session)
    {
        $this->authorize('update', $session);
        $this->exchanges->updateSession($session, $request->user(), $this->payload($request, $session->exchange));

        return redirect()->to(route('exchanges.show', $session->exchange_id).'#sessions')->with('success', 'Session updated.');
    }

    public function cancel(ExchangeSession $session)
    {
        $this->authorize('update', $session);
        $this->exchanges->cancelSession($session);

        return back()->with('success', 'Session cancelled.');
    }

    public function complete(ExchangeSession $session)
    {
        $this->authorize('update', $session);
        $this->exchanges->completeSession($session);

        return back()->with('success', 'Session marked as completed.');
    }

    /** The session skill must be one of the skills involved in the exchange. */
    private function payload(SessionRequest $request, Exchange $exchange): array
    {
        $data = $request->validated();
        $allowed = array_filter([$exchange->listing->skill_id, $exchange->offered_skill_id]);
        if (empty($data['skill_id']) || ! in_array((int) $data['skill_id'], $allowed, true)) {
            $data['skill_id'] = $exchange->listing->skill_id;
        }

        return $data;
    }
}
