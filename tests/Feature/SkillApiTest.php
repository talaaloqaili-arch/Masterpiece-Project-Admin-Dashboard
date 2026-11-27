<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_search_skills_and_filter_by_category(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $skill = Skill::factory()->for($category)->create(['name' => 'Python']);
        Skill::factory()->create(['name' => 'Guitar']);

        $this->actingAs($this->admin)
            ->getJson('/api/skills?search=python&category_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $skill->id)
            ->assertJsonPath('data.0.category.name', 'Programming');
    }

    public function test_admin_can_create_update_show_and_delete_skills(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)->postJson('/api/skills', [
            'category_id' => $category->id,
            'name' => 'API Skill',
            'description' => 'Created through the catalog API.',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'API Skill')
            ->assertJsonPath('data.category.id', $category->id);

        $skillId = $response->json('data.id');
        $this->patchJson('/api/skills/'.$skillId, ['name' => 'Updated API Skill'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated API Skill');

        $this->getJson('/api/skills/'.$skillId)
            ->assertOk()
            ->assertJsonPath('data.category.id', $category->id);

        $this->deleteJson('/api/skills/'.$skillId)->assertNoContent();
        $this->assertDatabaseMissing('skills', ['id' => $skillId]);
    }

    public function test_skill_api_rejects_invalid_data_and_protects_used_skills(): void
    {
        $category = Category::factory()->create();
        $skill = Skill::factory()->for($category)->create();

        $this->actingAs($this->admin)->postJson('/api/skills', [
            'category_id' => $category->id,
            'name' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        SkillListing::factory()->create(['skill_id' => $skill->id]);
        $this->deleteJson('/api/skills/'.$skill->id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'This skill is used by existing listings and cannot be deleted.');
        $this->assertModelExists($skill);
    }

    public function test_skill_api_is_only_available_to_admins(): void
    {
        $this->getJson('/api/skills')->assertUnauthorized();

        $student = User::factory()->create();
        $this->actingAs($student)->getJson('/api/skills')->assertForbidden();
    }

    public function test_user_skill_listing_category_comes_through_its_skill(): void
    {
        $category = Category::factory()->create();
        $skill = Skill::factory()->for($category)->create();
        $listing = UserSkillListing::factory()->create(['skill_id' => $skill->id]);

        $this->assertTrue($listing->category->is($category));
        $this->assertTrue($listing->skill->category->is($category));
    }
}
