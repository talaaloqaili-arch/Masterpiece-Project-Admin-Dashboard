<?php

namespace Tests\Feature;

use App\Models\AiRoadmap;
use App\Models\Exchange;
use App\Models\SkillListing;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Renders every page with the full demo dataset as guest, student and admin. */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render_for_guests(): void
    {
        $listing = SkillListing::active()->first();

        foreach (['/', '/about', '/how-it-works', '/assistant', '/explore', '/explore?q=python', '/listings',
            '/listings?type=offer&category=programming', '/listings?skill=figma', '/listings/'.$listing->id, '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/listings')->assertSee($listing->title);
    }

    public function test_login_page_does_not_display_demo_accounts(): void
    {
        app()->detectEnvironment(fn () => 'local');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Demo accounts')
            ->assertDontSee('admin@skillbridge.test')
            ->assertDontSee('maya@skillbridge.test')
            ->assertDontSee('leo@skillbridge.test')
            ->assertDontSee('Password123');
    }

    public function test_login_and_registration_pages_include_the_shared_video_panel(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="auth-wrap auth-split', false)
                ->assertSee('class="auth-visual"', false)
                ->assertSee(asset('vedio/istockphoto-2261192314-640_adpp_is.mp4'), false)
                ->assertSee('autoplay muted loop playsinline', false)
                ->assertSee('href="'.route('auth.google.redirect').'"', false)
                ->assertSee('Continue with Google');
        }
    }

    public function test_header_displays_the_custom_logo_image(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('src="'.asset('images/logo-footer.png').'"', false)
            ->assertSee('src="'.asset('images/logo-footer.png').'"', false)
            ->assertSee('alt="SkillBridge"', false);
    }

    public function test_home_navigation_scrolls_to_landing_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="#top"', false)
            ->assertSee('href="#explore"', false)
            ->assertSee('href="#listings"', false)
            ->assertSee('href="#how-it-works"', false)
            ->assertSee('href="#about"', false)
            ->assertSee('id="top"', false)
            ->assertSee('id="explore"', false)
            ->assertSee('id="listings"', false)
            ->assertSee('id="how-it-works"', false)
            ->assertSee('id="about"', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('href="'.route('explore.skills').'"', false)
            ->assertSee('href="'.route('listings.browse').'"', false);
    }

    public function test_listing_cards_use_the_matching_cover_images(): void
    {
        $response = $this->get('/listings')->assertOk();

        foreach ([
            '02_python_essentials.png',
            '03_figma_uiux.png',
            '04_digital_marketing.png',
            '05_excel_data_analysis.png',
            '06_english_conversation.png',
            '07_laravel_app.png',
            '08_figma_mentor.png',
            '09_seo_marketing.png',
            '10_php_basics.png',
            '11_power_bi.png',
        ] as $image) {
            $response->assertSee(asset('images/cards/'.$image), false);
        }
    }

    public function test_student_pages_render(): void
    {
        $maya = User::where('email', 'maya@skillbridge.test')->first();
        $exchange = Exchange::involving($maya)->where('status', 'active')->first();
        $other = User::where('email', 'leo@skillbridge.test')->first();
        $listing = $maya->listings()->first();

        $publicListing = $other->listings()->active()->firstOrFail();
        $urls = [
            '/dashboard', '/profile', '/my-skills', '/my-skills/learning', '/availability', '/my-listings',
            '/my-listings/create', '/my-listings/'.$listing->id.'/edit', '/students', '/students?matches=1',
            '/students/'.$other->id, '/exchanges/requests', '/exchanges/active', '/exchanges/'.$exchange->id,
            '/sessions', '/messages', '/messages?exchange='.$exchange->id, '/reviews', '/notifications',
            '/roadmaps', '/roadmaps/'.AiRoadmap::first()->id, '/settings', '/listings/'.$publicListing->id,
        ];
        foreach ($urls as $url) {
            $response = $this->actingAs($maya)->get($url);
            $this->assertSame(200, $response->getStatusCode(), "Unexpected response for {$url}.");
        }
        $this->actingAs($maya)->get('/dashboard')
            ->assertOk()
            ->assertSee('Credit balance')
            ->assertSee('aria-label="Credit balance: 1"', false);
    }

    public function test_every_seeded_student_can_open_their_dashboard_pages(): void
    {
        foreach (User::students()->get() as $student) {
            foreach (['/dashboard', '/exchanges/requests', '/exchanges/active', '/sessions', '/messages', '/reviews'] as $url) {
                $this->actingAs($student)->get($url)->assertOk();
            }
            foreach (Exchange::involving($student)->get() as $exchange) {
                $this->actingAs($student)->get('/exchanges/'.$exchange->id)->assertOk();
            }
        }
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::where('role', 'admin')->first();
        $exchange = Exchange::first();

        foreach (['/admin', '/admin/users', '/admin/users?role=student&status=active', '/admin/categories',
            '/admin/categories?edit=1', '/admin/skills', '/admin/skills?edit=1', '/admin/listings', '/admin/exchanges',
            '/admin/exchanges?status=active', '/admin/exchanges/'.$exchange->id, '/admin/reports',
            '/admin/reports?status=resolved', '/admin/settings', '/settings', '/notifications'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Admin visiting the student dashboard is redirected to the admin dashboard.
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_skills_page_uses_the_skills_api(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/skills')
            ->assertOk()
            ->assertSee('id="skillManager"', false)
            ->assertSee('api/skills')
            ->assertSee('id="skillForm"', false)
            ->assertSee('js/admin/skills.js');
    }

    public function test_admin_navigation_uses_admin_panel_label(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin');
        $response
            ->assertOk()
            ->assertSee('Admin Panel')
            ->assertSee('Logout');

        $html = $response->getContent();
        $logoutPosition = strpos($html, '>Logout</button>');
        $themeTogglePosition = strpos($html, 'data-theme-toggle');
        $this->assertNotFalse($logoutPosition);
        $this->assertNotFalse($themeTogglePosition);
        $this->assertLessThan(
            $logoutPosition,
            $themeTogglePosition
        );
    }

    public function test_admin_user_actions_render_as_accessible_icons(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('class="actions user-actions"', false)
            ->assertSee('class="user-actions-cell"', false)
            ->assertSee('class="b sm icon-action"', false)
            ->assertSee('aria-label="Suspend', false)
            ->assertSee('aria-label="Make admin', false)
            ->assertSee('title="Delete', false)
            ->assertSee('fa-user-slash', false)
            ->assertSee('fa-user-shield', false)
            ->assertDontSee('>Suspend</button>', false)
            ->assertDontSee('>Make admin</button>', false);
    }
}
