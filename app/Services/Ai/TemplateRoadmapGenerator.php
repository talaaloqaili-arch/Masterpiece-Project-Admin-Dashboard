<?php

namespace App\Services\Ai;

use App\Models\Skill;

/** Offline, deterministic generator used by default and as a fallback when the AI provider fails. */
class TemplateRoadmapGenerator implements RoadmapGenerator
{
    public function generate(Skill $skill, string $level, int $weeks, ?string $goal = null): array
    {
        $name = $skill->name;
        $phases = [
            ['Foundations of '.$name, 'Learn the core vocabulary, tools and mental models of '.$name.'. Set up your environment and complete a beginner tutorial.'],
            ['Guided practice', 'Work through small exercises with your exchange partner. Ask them to demonstrate how they approach typical '.$name.' tasks.'],
            ['Build a mini project', 'Apply what you learned to a small, real project'.($goal ? ' related to your goal: '.$goal : '').'. Share progress in your exchange sessions.'],
            ['Feedback and refinement', 'Ask your partner to review your work. Fix weak spots and repeat the exercises you found hardest.'],
            ['Teach it back', 'Explain the key ideas of '.$name.' to your partner or a peer. Teaching is the best test of understanding.'],
        ];
        if ($level !== 'beginner') {
            array_shift($phases);
            $phases[] = ['Go deeper', 'Explore advanced '.$name.' topics and best practices, and pick one specialisation to focus on next.'];
        }

        $perStep = max(1, intdiv($weeks, count($phases)));
        $steps = [];
        foreach ($phases as $i => [$title, $description]) {
            $steps[] = [
                'order' => $i + 1,
                'title' => $title,
                'description' => $description,
                'duration' => $perStep.' week'.($perStep > 1 ? 's' : ''),
                'resources' => ['Official '.$name.' documentation', 'Exchange session with your SkillBridge partner'],
            ];
        }

        return [
            'title' => $name.' roadmap ('.ucfirst($level).', '.$weeks.' weeks)',
            'description' => 'A '.$weeks.'-week plan to grow your '.$name.' skills from a '.$level.' level through peer exchange.',
            'steps' => $steps,
        ];
    }
}
