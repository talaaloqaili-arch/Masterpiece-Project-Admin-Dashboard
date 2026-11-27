<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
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
