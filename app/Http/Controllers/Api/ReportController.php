<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Report::STATUSES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $reports = $this->withReportables(Report::query())
            ->when($filters['status'] ?? 'pending', fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'data' => collect($reports->items())->map(fn (Report $report) => $this->reportData($report)),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'total' => $reports->total(),
            ],
        ]);
    }
    public function store(Request $request): JsonResponse
    {
        $typeMap = [
            'user' => User::class,
            'listing' => UserSkillListing::class,
            'message' => Message::class,
            'review' => Review::class,
            User::class => User::class,
            UserSkillListing::class => UserSkillListing::class,
            Message::class => Message::class,
            Review::class => Review::class,
        ];

        $data = $request->validate([
            'reporter_id' => ['required', 'integer', 'exists:users,id'],
            'reportable_type' => ['required', 'string', Rule::in(array_keys($typeMap))],
            'reportable_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(Report::STATUSES)],
        ]);

        $modelClass = $typeMap[$data['reportable_type']];
        $tableName = (new $modelClass)->getTable();

        $request->validate([
            'reportable_id' => ["exists:{$tableName},id"],
        ]);

        $report = Report::create([
            'reporter_id' => $data['reporter_id'],
            'reportable_type' => $modelClass,
            'reportable_id' => $data['reportable_id'],
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? Report::STATUSES[0],
        ]);

        $report = $this->withReportables(Report::query())->findOrFail($report->id);

        return response()->json([
            'message' => 'Report created.',
            'data' => $this->reportData($report),
        ], 201);
    }

    public function show(Report $report): JsonResponse
    {
        $report = $this->withReportables(Report::query())->findOrFail($report->id);

        return response()->json(['data' => $this->reportData($report)]);
    }

    public function update(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Report::STATUSES)],
            'suspend' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $report): void {
            $report->update(['status' => $data['status']]);

            if (! ($data['suspend'] ?? false)) {
                return;
            }

            $reportWithTarget = $this->withReportables(Report::query())->findOrFail($report->id);
            $owner = $this->reportedOwner($reportWithTarget->reportable);
            if ($owner && ! $owner->isAdmin()) {
                $owner->is_active = false;
                $owner->save();
            }
        });

        $report = $this->withReportables(Report::query())->findOrFail($report->id);

        return response()->json([
            'message' => 'Report marked as '.$report->status.'.',
            'data' => $this->reportData($report),
        ]);
    }
  
    private function withReportables(Builder $query): Builder
    {
        return $query->with([
            'reporter:id,name',
            'reportable' => fn (MorphTo $morph) => $morph->morphWith([
                Message::class => ['sender:id,name'],
                Review::class => ['reviewer:id,name'],
                UserSkillListing::class => ['user:id,name'],
                User::class => [],
            ]),
        ]);
    }

    private function reportData(Report $report): array
    {
        $target = $report->reportable;
        $content = match (true) {
            $target instanceof User => [
                'type' => 'user',
                'description' => $target->name.' ('.$target->email.') — '.($target->is_active ? 'active' : 'suspended'),
            ],
            $target instanceof UserSkillListing => [
                'type' => 'listing',
                'description' => $target->title.' by '.($target->user?->name ?? 'Unknown user'),
            ],
            $target instanceof Message => [
                'type' => 'message',
                'description' => 'Message by '.($target->sender?->name ?? 'Unknown user').': '.Str::limit($target->message, 300),
            ],
            $target instanceof Review => [
                'type' => 'review',
                'description' => 'Review by '.($target->reviewer?->name ?? 'Unknown user').' ('.$target->rating.'/5): '.Str::limit($target->comment ?? '', 300),
            ],
            default => null,
        };

        return [
            'id' => $report->id,
            'reason' => $report->reason,
            'description' => $report->description,
            'reportable_type' => $report->reportable_type,
            'reportable_id' => $report->reportable_id,
            'status' => $report->status,
            'created_at' => $report->created_at,
            'reporter' => $report->reporter ? [
                'id' => $report->reporter->id,
                'name' => $report->reporter->name,
            ] : null,
            'target' => $content,
        ];
    }

    private function reportedOwner(mixed $target): ?User
    {
        return match (true) {
            $target instanceof User => $target,
            $target instanceof UserSkillListing => $target->user,
            $target instanceof Message => $target->sender,
            $target instanceof Review => $target->reviewer,
            default => null,
        };
    }
}
