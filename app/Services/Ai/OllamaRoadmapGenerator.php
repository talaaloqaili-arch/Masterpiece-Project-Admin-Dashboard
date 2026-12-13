<?php

namespace App\Services\Ai;

use App\Models\Skill;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Uses a local Ollama model (same provider as the original SkillBridge frontend). */
class OllamaRoadmapGenerator implements RoadmapGenerator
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
        $prompt = implode("\n", [
            "Create a practical learning roadmap for \"{$skill->name}\" that takes a {$currentLevel} learner to {$targetLevel} over {$weeks} weeks.",
            "The learner can study {$hoursPerWeek} hours per week. Keep the plan realistic for this time budget.",
            $goal ? "The learner's goal: {$goal}" : '',
            'Respond with JSON only, matching: {"title": string, "description": string, "steps": [{"order": int, "title": string, "description": string, "duration": string, "resources": [string]}]}.',
            'Use between 4 and 8 ordered steps. Include practice and a measurable outcome for the target level.',
        ]);

        $response = Http::connectTimeout(5)
            ->timeout((int) config('services.ollama.timeout', 90))
            ->post(rtrim(config('services.ollama.url'), '/').'/api/chat', [
                'model' => config('services.ollama.model'),
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'format' => 'json',
                'stream' => false,
                'keep_alive' => (string) config('services.ollama.keep_alive', '30m'),
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Ollama returned HTTP '.$response->status().'.');
        }

        $data = json_decode((string) $response->json('message.content'), true);
        if (! is_array($data) || empty($data['steps']) || ! is_array($data['steps'])) {
            throw new RuntimeException('Ollama returned an invalid roadmap.');
        }

        $steps = [];
        foreach (array_values($data['steps']) as $i => $step) {
            $steps[] = [
                'order' => $i + 1,
                'title' => mb_substr((string) ($step['title'] ?? 'Step '.($i + 1)), 0, 200),
                'description' => mb_substr((string) ($step['description'] ?? ''), 0, 2000),
                'duration' => mb_substr((string) ($step['duration'] ?? ''), 0, 50),
                'resources' => array_slice(array_map('strval', (array) ($step['resources'] ?? [])), 0, 6),
            ];
        }

        return [
            'title' => mb_substr((string) ($data['title'] ?? $skill->name.' roadmap'), 0, 255),
            'description' => mb_substr((string) ($data['description'] ?? ''), 0, 2000),
            'steps' => $steps,
        ];
    }
}
