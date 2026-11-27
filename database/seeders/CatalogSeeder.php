<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** Categories and skills (the categories come from the original SkillBridge frontend). */
class CatalogSeeder extends Seeder
{
    public const CATALOG = [
        'Programming' => ['Writing software, from the basics to full projects.', [
            'Python' => 'Variables, functions and small automation projects.',
            'JavaScript' => 'Interactive web pages and modern ES features.',
            'PHP' => 'Server-side web development.',
            'Laravel' => 'The PHP framework for web artisans.',
            'Java' => 'Object-oriented programming fundamentals.',
            'SQL' => 'Querying and designing relational databases.',
        ]],
        'UI/UX Design' => ['Designing products people love to use.', [
            'Figma' => 'Wireframes, components and clickable prototypes.',
            'User Research' => 'Interviews, personas and usability testing.',
            'Brand Identity' => 'Logos, colour and typography systems.',
        ]],
        'Digital Marketing' => ['Reaching and growing an audience online.', [
            'Social Media Marketing' => 'Plan campaigns and grow a community.',
            'SEO' => 'Help people find your content on search engines.',
            'Copywriting' => 'Words that inform and convert.',
        ]],
        'Data Analysis' => ['Turning data into decisions.', [
            'Excel' => 'Formulas, pivot tables and charts.',
            'Power BI' => 'Interactive dashboards and reports.',
            'Statistics' => 'Descriptive and inferential statistics.',
        ]],
        'Languages' => ['Speak, read and write with confidence.', [
            'English Conversation' => 'Practice speaking in relaxed sessions.',
            'Arabic' => 'Modern Standard Arabic for beginners.',
            'French' => 'Everyday French conversation.',
        ]],
        'Video Editing' => ['Telling stories with video.', [
            'Premiere Pro' => 'Cutting, pacing and colour basics.',
            'CapCut' => 'Fast edits for short-form social video.',
            'Motion Graphics' => 'Animated titles and transitions.',
        ]],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $categoryName => [$description, $skills]) {
            $category = Category::updateOrCreate(['name' => $categoryName], ['description' => $description]);
            foreach ($skills as $name => $skillDescription) {
                $category->skills()->updateOrCreate(['name' => $name], ['description' => $skillDescription]);
            }
        }
    }
}
