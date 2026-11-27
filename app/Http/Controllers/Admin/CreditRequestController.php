<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditRequest;
use App\Services\CreditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CreditRequestController extends Controller
{
    public function __construct(private CreditService $credits) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(CreditRequest::STATUSES)],
        ]);
        $status = $filters['status'] ?? CreditRequest::PENDING;
        $requests = CreditRequest::with([
            'user',
            'session.exchange.requester',
            'session.exchange.recipient',
            'session.exchange.listing',
            'session.skill',
            'reviewer',
        ])->where('status', $status)->latest()->paginate(15)->withQueryString();

        return view('admin.credits', compact('requests', 'status'));
    }

    public function update(Request $request, CreditRequest $creditRequest)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in([CreditRequest::APPROVED, CreditRequest::REJECTED])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->credits->reviewRequest($request->user(), $creditRequest, $data['decision'], $data['review_note'] ?? null);

        return back()->with('success', 'Credit request '.$data['decision'].'.');
    }
}
