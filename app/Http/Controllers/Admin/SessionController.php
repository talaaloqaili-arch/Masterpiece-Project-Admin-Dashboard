<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeSession;
use App\Services\ExchangeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SessionController extends Controller
{
    public function __construct(private ExchangeService $exchanges) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(ExchangeSession::STATUSES)],
        ]);

        $sessions = ExchangeSession::with(['exchange.listing', 'teacher', 'learner', 'skill'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest('scheduled_at')
                ->paginate(20)
                ->withQueryString();

        return view('admin.sessions.index', compact('sessions', 'filters'));
    }

    public function show(ExchangeSession $session)
    {
        $session->load([
            'exchange.listing',
            'teacher',
            'learner',
            'requestedBy',
            'skill',
            'adminActions.admin',
        ]);

        return view('admin.sessions.show', compact('session'));
    }

    public function update(Request $request, ExchangeSession $session)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                ExchangeSession::ACCEPTED,
                ExchangeSession::REJECTED,
                ExchangeSession::CANCELLED,
                ExchangeSession::COMPLETED,
            ])],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->exchanges->adminUpdateSession(
            $request->user(),
            $session,
            $data['status'],
            $data['reason'],
        );

        return redirect()->route('admin.sessions.show', $session)
            ->with('success', 'Session updated and the administrative reason was recorded.');
    }
}
