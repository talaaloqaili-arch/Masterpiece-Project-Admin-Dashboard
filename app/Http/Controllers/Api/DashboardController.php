<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Report;
use App\Models\Review;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $byStatus = Exchange::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'data' => [
                'stats' => [
                    'students' => User::students()->count(),
                    'active_students' => User::students()->active()->count(),
                    'categories' => Category::count(),
                    'skills' => Skill::count(),
                    'listings' => SkillListing::count(),
                    'active_listings' => SkillListing::active()->count(),
                    'exchanges' => (int) $byStatus->sum(),
                    'sessions' => ExchangeSession::count(),
                    'reviews' => Review::count(),
                    'avg_rating' => round((float) Review::avg('rating'), 1),
                    'pending_reports' => Report::where('status', 'pending')->count(),
                ],
                'by_status' => collect(Exchange::STATUSES)
                    ->mapWithKeys(fn ($status) => [$status => (int) ($byStatus[$status] ?? 0)]),
                'top_skills' => Skill::withCount('listings')
                    ->orderByDesc('listings_count')
                    ->take(5)
                    ->get()
                    ->map(fn (Skill $skill) => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                        'listings_count' => $skill->listings_count,
                    ]),
                'latest_users' => User::latest()
                    ->take(5)
                    ->get(['id', 'name', 'email', 'role', 'created_at']),
                'latest_exchanges' => Exchange::with([
                    'requester:id,name',
                    'recipient:id,name',
                    'listing:id,title',
                ])->latest()->take(5)->get()->map(fn (Exchange $exchange) => [
                    'id' => $exchange->id,
                    'status' => $exchange->status,
                    'listing' => $exchange->listing?->title,
                    'requester' => $exchange->requester?->name,
                    'recipient' => $exchange->recipient?->name,
                ]),
            ],
        ]);
    }
}
