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

    public function test_personalized_inputs_are_persisted_and_sent_to_the_ai_generator(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => json_encode([
            'title' => 'Figma to expert', 'description' => 'A tailored plan',
            'steps' => [['title' => 'Prototype', 'description' => 'Create and test a prototype', 'duration' => '2 weeks', 'resources' => ['Figma docs']]],
        ])]])]);

        $user = User::factory()->create();
        $skill = Skill::factory()->create(['name' => 'Figma']);

        $this->actingAs($user)->post('/roadmaps', [
            'skill_id' => $skill->getKey(),
            'level' => 'intermediate',
            'target_level' => 'expert',
            'hours_per_week' => 7,
            'duration' => 'custom',
            'custom_weeks' => 9,
            'goal' => 'Build a portfolio prototype',
        ])->assertRedirect();

        $roadmap = $user->roadmaps()->firstOrFail();
        $this->assertSame('intermediate', $roadmap->current_level);
        $this->assertSame('expert', $roadmap->target_level);
        $this->assertSame(7, $roadmap->hours_per_week);
        $this->assertSame(9, $roadmap->duration_weeks);
        $this->assertSame('Build a portfolio prototype', $roadmap->goal);

        Http::assertSent(fn ($request) => str_contains($request->data()['messages'][0]['content'], 'intermediate learner to expert over 9 weeks')
            && str_contains($request->data()['messages'][0]['content'], '7 hours per week')
            && str_contains($request->data()['messages'][0]['content'], 'Build a portfolio prototype')
        );
    }

    public function test_target_level_must_be_higher_than_current_level(): void
    {
        $user = User::factory()->create();
        $skill = Skill::factory()->create();

        $this->actingAs($user)->post('/roadmaps', [
            'skill_id' => $skill->getKey(),
            'level' => 'advanced',
            'target_level' => 'intermediate',
            'hours_per_week' => 5,
            'duration' => '1-month',
        ])->assertSessionHasErrors('target_level');
    }

    public function test_invalid_current_level_keeps_roadmap_form_renderable(): void
    {
        $user = User::factory()->create();
        $skill = Skill::factory()->create();

        $this->actingAs($user)
            ->from(route('roadmaps.index'))
            ->post(route('roadmaps.store'), [
                'skill_id' => $skill->getKey(),
                'level' => 'invalid',
                'target_level' => 'expert',
                'hours_per_week' => 5,
                'duration' => '1-month',
            ])
            ->assertRedirect(route('roadmaps.index'))
            ->assertSessionHasErrors('level');

        $this->get(route('roadmaps.index'))->assertOk();
    }
}
