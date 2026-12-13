<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Exchange;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_analytics_endpoint_returns_aggregates_from_platform_records(): void
    {
        $activeStudent = User::factory()->create([
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
        ]);
        $inactiveStudent = User::factory()->suspended()->create([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);
        $category = Category::factory()->create(['name' => 'Programming']);
        $skill = Skill::factory()->for($category)->create(['name' => 'Laravel']);
        $listing = UserSkillListing::factory()
            ->for($activeStudent)
            ->for($skill)
            ->create(['title' => 'Laravel coaching']);

        Exchange::factory()->create([
            'listing_id' => $listing->id,
            'offered_skill_id' => $skill->id,
            'requester_id' => $inactiveStudent->id,
            'recipient_id' => $activeStudent->id,
            'status' => Exchange::PENDING,
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
        ]);
        Exchange::factory()->completed()->create([
            'listing_id' => $listing->id,
            'offered_skill_id' => $skill->id,
            'requester_id' => $inactiveStudent->id,
            'recipient_id' => $activeStudent->id,
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(5),
            'completed_at' => now()->subDays(5),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.reports.analytics', ['period' => '12m']))
            ->assertOk()
            ->assertJsonPath('summary.total_users', 2)
            ->assertJsonPath('summary.active_users', 1)
            ->assertJsonPath('summary.inactive_users', 1)
            ->assertJsonPath('summary.total_skills', 1)
            ->assertJsonPath('summary.total_exchanges', 2)
            ->assertJsonPath('summary.completed_exchanges', 1)
            ->assertJsonPath('summary.pending_exchanges', 1)
            ->assertJsonPath('charts.popular_skills.labels.0', 'Laravel')
            ->assertJsonPath('charts.popular_skills.data.0', 1)
            ->assertJsonPath('charts.category_listings.labels.0', 'Programming')
            ->assertJsonPath('charts.category_listings.data.0', 1);

        $this->assertSame(2, array_sum($response->json('charts.user_growth.data')));
        $this->assertSame(0, array_sum($response->json('charts.user_growth.previous')));
        $this->assertSame(2, array_sum($response->json('charts.exchange_activity.created')));
        $this->assertSame(1, array_sum($response->json('charts.exchange_activity.completed')));
    }

    public function test_trend_ranges_use_daily_weekly_and_monthly_buckets(): void
    {
        $admin = $this->actingAs($this->admin);

        $daily = $admin->getJson(route('admin.reports.analytics', ['period' => '30d']))->assertOk();
        $weekly = $admin->getJson(route('admin.reports.analytics', ['period' => '90d']))->assertOk();
        $monthly = $admin->getJson(route('admin.reports.analytics', ['period' => '12m']))->assertOk();

        $this->assertCount(30, $daily->json('charts.user_growth.labels'));
        $this->assertCount(13, $weekly->json('charts.user_growth.labels'));
        $this->assertCount(12, $monthly->json('charts.user_growth.labels'));
    }

    public function test_analytics_endpoint_requires_an_active_administrator(): void
    {
        $url = route('admin.reports.analytics');

        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->suspended()->create())->getJson($url)->assertForbidden();
    }

    public function test_analytics_endpoint_validates_the_trend_period(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('admin.reports.analytics', ['period' => 'all-time']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('period');
    }

    public function test_reports_page_renders_analytics_and_keeps_moderation_tools(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewIs('admin.reports')
            ->assertViewHas('reports')
            ->assertViewHas('filters')
            ->assertSee('Student growth')
            ->assertSee('Community reports');
    }
}
