<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Report;
use App\Models\Review;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $byStatus = Exchange::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $stats = [
                'students' => User::students()->count(),
                'active_students' => User::students()->active()->count(),
                'categories' => Category::count(),
                'skills' => Skill::count(),
                'listings' => SkillListing::count(),
                'active_listings' => SkillListing::active()->count(),
                'exchanges' => $byStatus->sum(),
                'sessions' => ExchangeSession::count(),
                'reviews' => Review::count(),
                'avg_rating' => round((float) Review::avg('rating'), 1),
                'pending_reports' => Report::where('status', 'pending')->count(),
            ];
        $topSkills = Skill::withCount('listings')->orderByDesc('listings_count')->take(5)->get();
        $latestUsers = User::latest()->take(5)->get();
        $latestExchanges = Exchange::with(['requester', 'recipient', 'listing'])->latest()->take(5)->get();
        $byStatus = collect(Exchange::STATUSES)->mapWithKeys(fn ($status) => [
            $status => (int) ($byStatus[$status] ?? 0),
        ]);

        return view('admin.dashboard', compact('stats', 'byStatus', 'topSkills', 'latestUsers', 'latestExchanges'));
    }
}
