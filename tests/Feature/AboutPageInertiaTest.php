<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AboutPageInertiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_is_rendered_as_an_inertia_page_with_its_shared_layout_data(): void
    {
        $this->get('/about')->assertInertia(fn (Assert $page) => $page
            ->component('About')
            ->where('currentRoute', 'about')
            ->where('platform.site_name', 'SkillBridge')
            ->where('urls.exploreSkills', route('explore.skills'))
            ->where('urls.listingsBrowse', route('listings.browse'))
        );
    }
}
