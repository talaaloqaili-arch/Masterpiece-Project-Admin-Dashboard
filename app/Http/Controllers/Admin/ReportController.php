<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exchange;
use App\Models\Message;
use App\Models\Report;
use App\Models\Review;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(Report::STATUSES)]]);

        $reports = Report::with(['reporter', 'reportable' => fn (MorphTo $morph) => $morph->morphWith([
            Message::class => ['sender'],
            Review::class => ['reviewer'],
            UserSkillListing::class => ['user'],
            User::class => [],
        ])])
            ->when($filters['status'] ?? 'pending', fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.reports', compact('reports', 'filters'));
    }

    public function analytics(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'period' => ['sometimes', 'string', Rule::in(['30d', '90d', '12m'])],
        ]);
        $period = $filters['period'] ?? '12m';
        $now = CarbonImmutable::now();
        $end = $now->endOfDay();
        [$start, $grain] = match ($period) {
            '30d' => [$now->startOfDay()->subDays(29), 'day'],
            '90d' => [$now->startOfDay()->subDays(89), 'week'],
            default => [$now->startOfMonth()->subMonths(11), 'month'],
        };
        $previousStart = match ($period) {
            '30d' => $start->subDays(30),
            '90d' => $start->subDays(90),
            default => $start->subMonths(12),
        };
        $previousEnd = $start->subDay()->endOfDay();
        $buckets = $this->analyticsBuckets($start, $end, $grain);
        $previousBuckets = $this->analyticsBuckets($previousStart, $previousEnd, $grain);
        $labels = array_map(
            fn (string $date) => CarbonImmutable::parse($date)->format($grain === 'month' ? 'M Y' : 'M j'),
            array_keys($buckets),
        );

        $usersByDay = User::students()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->get();
        $previousUsersByDay = User::students()
            ->whereBetween('created_at', [$previousStart, $previousEnd])
            ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->get();

        $exchangesByDay = DB::table('exchanges')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->get();

        $completedByDay = DB::table('exchanges')
            ->where('status', Exchange::COMPLETED)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end])
            ->selectRaw('DATE(completed_at) as activity_date, COUNT(*) as total')
            ->groupByRaw('DATE(completed_at)')
            ->get();

        $requesterActivity = DB::table('exchanges')
            ->join('users as participants', 'participants.id', '=', 'exchanges.requester_id')
            ->where('participants.role', User::ROLE_STUDENT)
            ->whereBetween('exchanges.created_at', [$start, $end])
            ->selectRaw('DATE(exchanges.created_at) as activity_date, exchanges.requester_id as user_id');
        $recipientActivity = DB::table('exchanges')
            ->join('users as participants', 'participants.id', '=', 'exchanges.recipient_id')
            ->where('participants.role', User::ROLE_STUDENT)
            ->whereBetween('exchanges.created_at', [$start, $end])
            ->selectRaw('DATE(exchanges.created_at) as activity_date, exchanges.recipient_id as user_id');
        $participantsByDay = DB::query()
            ->fromSub($requesterActivity->unionAll($recipientActivity), 'participants')
            ->selectRaw('activity_date, COUNT(DISTINCT user_id) as total')
            ->groupBy('activity_date')
            ->get();

        $studentSummary = User::students()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
            ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive')
            ->first();
        $exchangeStatusCounts = Exchange::query()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $popularSkills = DB::table('user_skill_listings as listings')
            ->join('users', 'users.id', '=', 'listings.user_id')
            ->join('skills', 'skills.id', '=', 'listings.skill_id')
            ->where('users.role', User::ROLE_STUDENT)
            ->where('listings.listing_type', UserSkillListing::TYPE_OFFER)
            ->where('listings.status', UserSkillListing::STATUS_ACTIVE)
            ->select('skills.name')
            ->selectRaw('COUNT(DISTINCT listings.user_id) as total')
            ->groupBy('skills.id', 'skills.name')
            ->orderByDesc('total')
            ->orderBy('skills.name')
            ->limit(8)
            ->get();

        $categoryListings = DB::table('user_skill_listings as listings')
            ->join('users', 'users.id', '=', 'listings.user_id')
            ->join('skills', 'skills.id', '=', 'listings.skill_id')
            ->join('categories', 'categories.id', '=', 'skills.category_id')
            ->where('users.role', User::ROLE_STUDENT)
            ->where('listings.listing_type', UserSkillListing::TYPE_OFFER)
            ->where('listings.status', UserSkillListing::STATUS_ACTIVE)
            ->select('categories.name')
            ->selectRaw('COUNT(listings.id) as total')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->orderBy('categories.name')
            ->get();

        $statuses = Exchange::STATUSES;
        $exchangeTotals = array_map(
            fn (string $status) => (int) ($exchangeStatusCounts[$status] ?? 0),
            $statuses,
        );

        return response()->json([
            'period' => $period,
            'summary' => [
                'total_users' => (int) ($studentSummary->total ?? 0),
                'active_users' => (int) ($studentSummary->active ?? 0),
                'inactive_users' => (int) ($studentSummary->inactive ?? 0),
                'total_skills' => (int) Skill::query()->count(),
                'total_exchanges' => (int) $exchangeStatusCounts->sum(),
                'completed_exchanges' => (int) ($exchangeStatusCounts[Exchange::COMPLETED] ?? 0),
                'pending_exchanges' => (int) ($exchangeStatusCounts[Exchange::PENDING] ?? 0),
            ],
            'charts' => [
                'user_growth' => [
                    'labels' => $labels,
                    'data' => $this->analyticsSeries($buckets, $usersByDay, $grain, $start),
                    'previous' => $this->analyticsSeries($previousBuckets, $previousUsersByDay, $grain, $previousStart),
                ],
                'popular_skills' => [
                    'labels' => $popularSkills->pluck('name')->all(),
                    'data' => $popularSkills->pluck('total')->map(fn ($total) => (int) $total)->all(),
                ],
                'category_listings' => [
                    'labels' => $categoryListings->pluck('name')->all(),
                    'data' => $categoryListings->pluck('total')->map(fn ($total) => (int) $total)->all(),
                ],
                'exchange_status' => [
                    'labels' => array_map('ucfirst', $statuses),
                    'data' => $exchangeTotals,
                ],
                'exchange_activity' => [
                    'labels' => $labels,
                    'created' => $this->analyticsSeries($buckets, $exchangesByDay, $grain, $start),
                    'completed' => $this->analyticsSeries($buckets, $completedByDay, $grain, $start),
                ],
                'student_participation' => [
                    'labels' => $labels,
                    'data' => $this->analyticsSeries($buckets, $participantsByDay, $grain, $start),
                ],
                'user_activity' => [
                    'labels' => ['Active accounts', 'Inactive accounts'],
                    'data' => [
                        (int) ($studentSummary->active ?? 0),
                        (int) ($studentSummary->inactive ?? 0),
                    ],
                ],
            ],
        ]);
    }

    private function analyticsBuckets(CarbonImmutable $start, CarbonImmutable $end, string $grain): array
    {
        $cursor = match ($grain) {
            'day' => $start,
            'week' => $start,
            default => $start->startOfMonth(),
        };
        $interval = match ($grain) {
            'day' => '1 day',
            'week' => '1 week',
            default => '1 month',
        };
        $buckets = [];

        foreach (CarbonPeriod::create($cursor, $interval, $end) as $date) {
            $buckets[$date->format('Y-m-d')] = 0;
        }

        return $buckets;
    }

    private function analyticsSeries(array $buckets, iterable $rows, string $grain, CarbonImmutable $start): array
    {
        foreach ($rows as $row) {
            $date = CarbonImmutable::parse($row->activity_date);
            $key = match ($grain) {
                'day' => $date->format('Y-m-d'),
                'week' => $start->addWeeks(intdiv((int) $start->startOfDay()->diffInDays($date->startOfDay()), 7))->format('Y-m-d'),
                default => $date->startOfMonth()->format('Y-m-d'),
            };

            if (array_key_exists($key, $buckets)) {
                $buckets[$key] += (int) $row->total;
            }
        }

        return array_values($buckets);
    }

    public function update(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Report::STATUSES)],
            'suspend' => ['nullable', 'boolean'],
        ]);
        $report->update(['status' => $data['status']]);

        // Optional moderation action: suspend the owner of the reported content.
        if ($request->boolean('suspend') && $report->reportable) {
            $owner = match (true) {
                $report->reportable instanceof User => $report->reportable,
                $report->reportable instanceof UserSkillListing => $report->reportable->user,
                $report->reportable instanceof Message => $report->reportable->sender,
                $report->reportable instanceof Review => $report->reportable->reviewer,
                default => null,
            };
            if ($owner && ! $owner->isAdmin()) {
                $owner->is_active = false;
                $owner->save();
            }
        }

        return back()->with('success', 'Report marked as '.$data['status'].'.');
    }
}
