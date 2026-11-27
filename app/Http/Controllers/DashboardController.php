<?php

namespace App\Http\Controllers;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Services\CreditService;
use App\Services\MatchService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MatchService $matches, CreditService $credits)
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $exchangeIds = $user->exchanges()->pluck('id');

        return view('dashboard.index', [
            'stats' => [
                'known' => $user->listings()->offering()->distinct('skill_id')->count('skill_id'),
                'wanted' => $user->listings()->requesting()->distinct('skill_id')->count('skill_id'),
                'listings' => $user->listings()->active()->count(),
                'pending' => $user->receivedExchanges()->where('status', Exchange::PENDING)->count(),
                'active' => $user->exchanges()->where('status', Exchange::ACTIVE)->count(),
                'rating' => $user->averageRating(),
                'credits' => $credits->balance($user),
            ],
            'upcoming' => ExchangeSession::whereIn('exchange_id', $exchangeIds)
                ->where('status', ExchangeSession::SCHEDULED)->where('scheduled_at', '>=', now())
                ->with(['exchange.requester', 'exchange.recipient', 'exchange.listing', 'skill'])
                ->orderBy('scheduled_at')->take(4)->get(),
            'requests' => $user->receivedExchanges()->where('status', Exchange::PENDING)
                ->with(['requester', 'listing', 'offeredSkill'])->latest()->take(4)->get(),
            'recommended' => $matches->recommendedListings($user, 4),
            'notifications' => $user->unreadNotifications()->take(5)->get(),
            'profileIncomplete' => blank($user->bio) || $user->listings()->doesntExist(),
        ]);
    }
}
