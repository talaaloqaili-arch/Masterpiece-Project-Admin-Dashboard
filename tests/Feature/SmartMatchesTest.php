<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Services\MatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmartMatchesTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_uses_active_reciprocal_skills_and_supports_exchange_requests(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => '{}']])]);
        config(['services.ollama.url' => 'http://ollama.test']);

        [$learner, $php, $figma] = $this->createCurrentProfile();
        $partner = User::factory()->create(['name' => 'Mutual Partner']);
        $this->listing($partner, $figma, 'offer', 'advanced', 'Teach Figma');
        $this->listing($partner, $php, 'request', 'learning', 'Learn PHP');

        $oneWay = User::factory()->create(['name' => 'One Way Partner']);
        $this->listing($oneWay, $figma, 'offer', 'beginner', 'Offer Figma');
        $this->listing($oneWay, $figma, 'offer', 'beginner', 'Duplicate Figma offer');

        $inactive = User::factory()->suspended()->create(['name' => 'Inactive Partner']);
        $this->listing($inactive, $figma, 'offer', 'expert', 'Inactive offer');

        $unrelated = User::factory()->create(['name' => 'Unrelated Partner']);
        $otherSkill = Skill::factory()->create(['name' => 'Unrelated skill']);
        $this->listing($unrelated, $otherSkill, 'offer', 'expert', 'Unrelated offer');

        $matches = app(MatchService::class)->recommendedStudents($learner);
        $this->assertSame(
            [['name' => 'Mutual Partner', 'score' => 100], ['name' => 'One Way Partner', 'score' => 55]],
            $matches->map(fn (array $match) => [
                'name' => $match['user']->name,
                'score' => $match['score'],
            ])->all()
        );

        $response = $this->actingAs($learner)
            ->get(route('students.matches'))
            ->assertOk()
            ->assertSee('AI Smart Matches')
            ->assertSee('Mutual Partner')
            ->assertSee('One Way Partner')
            ->assertSee('100% compatible')
            ->assertSee('55% compatible')
            ->assertSee('Send exchange request')
            ->assertDontSee('Inactive Partner')
            ->assertDontSee('Unrelated Partner');

        $targetListing = UserSkillListing::query()
            ->where('user_id', $partner->getKey())
            ->where('skill_id', $figma->getKey())
            ->where('listing_type', 'offer')
            ->firstOrFail();

        $response->assertSee(route('exchanges.store', $targetListing), false);

        $this->post(route('exchanges.store', $targetListing), [
            'offered_skill_id' => $php->getKey(),
            'message' => 'I can teach PHP while learning Figma.',
        ])->assertRedirect();

        $this->assertDatabaseHas('exchanges', [
            'listing_id' => $targetListing->getKey(),
            'requester_id' => $learner->getKey(),
            'recipient_id' => $partner->getKey(),
            'offered_skill_id' => $php->getKey(),
            'status' => 'pending',
        ]);
    }

    public function test_match_filters_apply_to_skill_category_score_proficiency_and_mutuality(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => '{}']])]);
        config(['services.ollama.url' => 'http://ollama.test']);

        [$learner, $php, $figma] = $this->createCurrentProfile();
        $partner = User::factory()->create(['name' => 'Advanced Partner']);
        $this->listing($partner, $figma, 'offer', 'advanced', 'Teach Figma');
        $this->listing($partner, $php, 'request', 'learning', 'Learn PHP');

        $beginner = User::factory()->create(['name' => 'Beginner Partner']);
        $this->listing($beginner, $figma, 'offer', 'beginner', 'Offer Figma');

        $filtered = $this->actingAs($learner)
            ->get(route('students.matches', [
                'category_id' => $figma->category_id,
                'skill_id' => $figma->getKey(),
                'min_score' => 80,
                'proficiency_level' => 'advanced',
                'mutual_only' => 1,
                'sort' => 'compatibility',
            ]))
            ->assertOk()
            ->assertSee('Advanced Partner')
            ->assertDontSee('Beginner Partner');

        $filtered->assertSee('Two-way exchange match');

        $this->get(route('students.matches', ['proficiency_level' => 'expert']))
            ->assertOk()
            ->assertSee('No compatible matches found');
    }

    public function test_student_dashboard_exposes_smart_matches_and_roadmap_links(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => '{}']])]);
        config(['services.ollama.url' => 'http://ollama.test']);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('AI Smart Matches')
            ->assertSee(route('students.matches'), false)
            ->assertSee(route('roadmaps.index'), false);

        $this->assertNotNull($user->fresh()->last_active_at);
    }

    public function test_recent_sort_uses_recorded_student_activity(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => '{}']])]);
        config(['services.ollama.url' => 'http://ollama.test']);

        [$learner, , $figma] = $this->createCurrentProfile();
        $older = User::factory()->create(['name' => 'Older activity', 'last_active_at' => now()->subDay()]);
        $this->listing($older, $figma, 'offer', 'advanced', 'Teach Figma');
        $newer = User::factory()->create(['name' => 'Recent activity', 'last_active_at' => now()->subHour()]);
        $this->listing($newer, $figma, 'offer', 'advanced', 'Teach Figma');

        $matches = app(MatchService::class)->recommendedStudents($learner, ['sort' => 'recent']);

        $this->assertSame(
            ['Recent activity', 'Older activity'],
            $matches->pluck('user.name')->all()
        );
    }

    public function test_match_explanations_are_generated_from_only_the_matching_skill_evidence(): void
    {
        config([
            'services.ollama.url' => 'http://ollama.test',
            'services.ollama.model' => 'llama3.2:3b',
        ]);

        [$learner, $php, $figma] = $this->createCurrentProfile();
        $partner = User::factory()->create(['name' => 'Match Partner']);
        $this->listing($partner, $figma, 'offer', 'advanced', 'Teach Figma');
        $this->listing($partner, $php, 'request', 'learning', 'Learn PHP');
        Http::fake([
            'ollama.test/*' => Http::response([
                'message' => [
                    'content' => json_encode([
                        (string) $partner->getKey() => 'You can learn Figma and teach PHP in return.',
                    ]),
                ],
            ]),
        ]);

        $matches = app(MatchService::class)->recommendedStudents($learner);

        $this->assertSame('You can learn Figma and teach PHP in return.', $matches->first()['explanation']);
        Http::assertSent(function (Request $request) use ($figma, $partner, $php) {
            $evidence = json_decode($request['messages'][1]['content'], true);

            return $request->url() === 'http://ollama.test/api/chat'
                && $request['model'] === 'llama3.2:3b'
                && $request['format'] === 'json'
                && $evidence === [
                    (string) $partner->getKey() => [
                        'score' => 100,
                        'can_teach' => [$figma->name],
                        'can_learn' => [$php->name],
                    ],
                ];
        });
    }

    private function createCurrentProfile(): array
    {
        $learner = User::factory()->create(['name' => 'Current Learner']);
        $programming = Category::factory()->create(['name' => 'Programming']);
        $design = Category::factory()->create(['name' => 'Design']);
        $php = Skill::factory()->create(['category_id' => $programming->getKey(), 'name' => 'PHP']);
        $figma = Skill::factory()->create(['category_id' => $design->getKey(), 'name' => 'Figma']);

        $this->listing($learner, $php, 'offer', 'advanced', 'Teach PHP');
        $this->listing($learner, $figma, 'request', 'learning', 'Learn Figma');

        return [$learner, $php, $figma];
    }

    private function listing(User $user, Skill $skill, string $type, string $level, string $title): UserSkillListing
    {
        return UserSkillListing::factory()->for($user)->create([
            'skill_id' => $skill->getKey(),
            'title' => $title,
            'listing_type' => $type,
            'proficiency_level' => $level,
        ]);
    }
}
