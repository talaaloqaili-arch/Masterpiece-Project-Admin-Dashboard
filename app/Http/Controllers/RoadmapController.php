<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoadmapRequest;
use App\Models\AiRoadmap;
use App\Models\Category;
use App\Models\Skill;
use App\Services\Ai\RoadmapService;
use Illuminate\Http\Request;

class RoadmapController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.roadmaps.index', [
            'roadmaps' => $request->user()->roadmaps()->with('skill')->latest()->get(),
            'categories' => Category::with(['skills' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'wantedIds' => $request->user()->wantedSkills()->pluck('skills.id'),
            'driver' => config('services.ai.roadmap_driver'),
        ]);
    }

    public function store(RoadmapRequest $request, RoadmapService $service)
    {
        $data = $request->validated();
        $roadmap = $service->create(
            $request->user(),
            Skill::findOrFail($data['skill_id']),
            $data['level'],
            (int) $data['weeks'],
            $data['goal'] ?? null,
        );

        return redirect()->route('roadmaps.show', $roadmap)->with('success', 'Your learning roadmap is ready.');
    }

    public function show(AiRoadmap $roadmap)
    {
        $this->authorize('view', $roadmap);

        return view('dashboard.roadmaps.show', ['roadmap' => $roadmap->load('skill.category')]);
    }

    public function destroy(AiRoadmap $roadmap)
    {
        $this->authorize('delete', $roadmap);
        $roadmap->delete();

        return redirect()->route('roadmaps.index')->with('success', 'Roadmap deleted.');
    }
}
