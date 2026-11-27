<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exchange;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExchangeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(Exchange::STATUSES)]]);

        return view('admin.exchanges.index', [
            'exchanges' => Exchange::with(['listing', 'requester', 'recipient'])
                ->withCount(['sessions', 'messages'])
                ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    /** Moderation view. Message contents stay private; only counts are shown. */
    public function show(Exchange $exchange)
    {
        $exchange->load(['listing.skill', 'requester', 'recipient', 'offeredSkill', 'sessions', 'reviews.reviewer'])
            ->loadCount('messages');

        return view('admin.exchanges.show', compact('exchange'));
    }

    public function update(Request $request, Exchange $exchange)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Exchange::STATUSES)]]);

        $exchange->status = $data['status'];
        if ($data['status'] === Exchange::ACTIVE && ! $exchange->started_at) {
            $exchange->started_at = now();
        }
        if ($data['status'] === Exchange::COMPLETED && ! $exchange->completed_at) {
            $exchange->completed_at = now();
        }
        $exchange->save();

        return back()->with('success', 'Exchange status changed to '.$data['status'].'.');
    }
}
