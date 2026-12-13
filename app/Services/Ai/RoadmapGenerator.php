<?php

namespace App\Services\Ai;

use App\Models\Skill;

/**
 * Contract for AI roadmap providers. Swap the implementation in
 * AppServiceProvider (config('services.ai.roadmap_driver')) to connect a provider.
 */
interface RoadmapGenerator
{
    /**
     * @return array{title:string, description:string, steps:array<int, array{order:int, title:string, description:string, duration:string, resources:array<int,string>}>}
     */
    public function generate(
        Skill $skill,
        string $currentLevel,
        string $targetLevel,
        int $weeks,
        int $hoursPerWeek,
        ?string $goal = null,
    ): array;
}
