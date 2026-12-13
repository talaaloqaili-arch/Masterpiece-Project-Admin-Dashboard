<?php

namespace App\Services\Ai;

use App\Models\Skill;

/** Offline, deterministic generator used by default and as a fallback when the AI provider fails. */
class TemplateRoadmapGenerator implements RoadmapGenerator
{
    public function generate(
        Skill $skill,
        string $currentLevel,
        string $targetLevel,
        int $weeks,
        int $hoursPerWeek,
        ?string $goal = null,
    ): array
    {
        $name = $skill->name;
        $phases = [
            ['Foundations of '.$name, 'Review the core vocabulary, tools and mental models of '.$name.'. Set up your environment and complete a guided lesson.'],
            ['Guided practice', 'Work through small exercises with your exchange partner. Ask them to demonstrate how they approach typical '.$name.' tasks.'],
            ['Build a mini project', 'Apply what you learned to a small, real project'.($goal ? ' related to your goal: '.$goal : '').'. Share progress in your exchange sessions.'],
            ['Feedback and refinement', 'Ask your partner to review your work. Fix weak spots and repeat the exercises you found hardest.'],
            ['Reach '.$targetLevel, 'Demonstrate the target '.$targetLevel.' level by completing a project and explaining your decisions to your exchange partner.'],
        ];
        if ($currentLevel !== 'beginner') {
            array_shift($phases);
            $phases[] = ['Go deeper', 'Explore '.$targetLevel.' '.$name.' topics and best practices, then apply them in a focused project.'];
        }

        $daysPerStep = intdiv($weeks * 7, count($phases));
        $extraDays = ($weeks * 7) % count($phases);
        $steps = [];
        foreach ($phases as $i => [$title, $description]) {
            $stepDays = $daysPerStep + ($i < $extraDays ? 1 : 0);
            $stepWeeks = intdiv($stepDays, 7);
            $remainingDays = $stepDays % 7;
            $duration = $stepWeeks > 0 ? $stepWeeks.' week'.($stepWeeks > 1 ? 's' : '') : '';
            if ($remainingDays > 0) {
                $duration .= ($duration === '' ? '' : ' ').$remainingDays.' day'.($remainingDays > 1 ? 's' : '');
            }

            $steps[] = [
                'order' => $i + 1,
                'title' => $title,
                'description' => $description.' Plan for about '.$hoursPerWeek.' hours each week.',
                'duration' => $duration,
                'resources' => ['Official '.$name.' documentation', 'Exchange session with your SkillBridge partner'],
            ];
        }

        return [
            'title' => $name.' roadmap ('.ucfirst($currentLevel).' to '.$targetLevel.', '.$weeks.' weeks)',
            'description' => 'A '.$weeks.'-week peer-learning plan to grow '.$name.' from '.$currentLevel.' to '.$targetLevel.' with about '.$hoursPerWeek.' hours of study per week.'.
                ($goal ? ' Goal: '.$goal : ''),
            'steps' => $steps,
        ];
    }
}
