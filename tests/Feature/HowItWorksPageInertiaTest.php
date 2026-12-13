<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HowItWorksPageInertiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_how_it_works_page_is_rendered_as_an_inertia_page_with_its_shared_layout_data(): void
    {
        $this->get('/how-it-works')->assertInertia(fn (Assert $page) => $page
            ->component('HowItWorks')
            ->where('currentRoute', 'how')
            ->where('platform.site_name', 'SkillBridge')
            ->where('urls.exploreSkills', route('explore.skills'))
        );
    }
}
