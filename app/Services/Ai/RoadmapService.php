<?php

namespace App\Services\Ai;

use App\Models\AiRoadmap;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class RoadmapService
{
    public function __construct(
        private RoadmapGenerator $generator,
        private TemplateRoadmapGenerator $fallback,
    ) {}

    public function create(User $user, Skill $skill, string $level, int $weeks, ?string $goal = null): AiRoadmap
    {
        try {
            $plan = $this->generator->generate($skill, $level, $weeks, $goal);
        } catch (Throwable $e) {
            Log::warning('AI roadmap provider failed, using template fallback: '.$e->getMessage());
            $plan = $this->fallback->generate($skill, $level, $weeks, $goal);
        }

        return $user->roadmaps()->create([
            'skill_id' => $skill->id,
            'title' => $plan['title'],
            'description' => $plan['description'],
            'steps' => $plan['steps'],
        ]);
    }
}
