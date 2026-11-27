<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use App\Services\Ai\OllamaRoadmapGenerator;
use App\Services\Ai\RoadmapGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiRoadmapProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ai.roadmap_driver' => 'ollama', 'services.ollama.url' => 'http://ollama.test']);
    }

    public function test_ollama_driver_is_bound_and_parses_json_steps(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => json_encode([
            'title' => 'Figma in 4 weeks', 'description' => 'Plan',
            'steps' => [['title' => 'Basics', 'description' => 'Frames', 'duration' => '1 week', 'resources' => ['Docs']],
                ['title' => 'Components', 'description' => 'Reuse', 'duration' => '1 week', 'resources' => []]],
        ])]])]);

        $this->assertInstanceOf(OllamaRoadmapGenerator::class, app(RoadmapGenerator::class));

        $user = User::factory()->create();
        $skill = Skill::factory()->create(['name' => 'Figma']);
        $this->actingAs($user)->post('/roadmaps', ['skill_id' => $skill->id, 'level' => 'beginner', 'weeks' => 4])->assertRedirect();

        $roadmap = $user->roadmaps()->firstOrFail();
        $this->assertSame('Figma in 4 weeks', $roadmap->title);
        $this->assertSame([1, 2], array_column($roadmap->steps, 'order'));
    }

    public function test_falls_back_to_template_when_provider_fails(): void
    {
        Http::fake(['ollama.test/*' => Http::response('down', 500)]);

        $user = User::factory()->create();
        $skill = Skill::factory()->create(['name' => 'Figma']);
        $this->actingAs($user)->post('/roadmaps', ['skill_id' => $skill->id, 'level' => 'beginner', 'weeks' => 5])->assertRedirect();

        $roadmap = $user->roadmaps()->firstOrFail();
        $this->assertStringContainsString('Figma roadmap', $roadmap->title);
        $this->assertNotEmpty($roadmap->steps);
    }
}
