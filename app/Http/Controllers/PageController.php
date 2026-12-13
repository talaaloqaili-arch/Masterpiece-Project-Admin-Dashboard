<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exchange;
use App\Models\SkillListing;
use App\Models\User;
use Inertia\Inertia;

class PageController extends Controller
{
    public function home()
    {
        $popular = SkillListing::active()->with(['user', 'skill.category'])
            ->whereHas('user', fn ($q) => $q->active())->latest()->take(4)->get();

        return view('pages.home', [
            'popular' => $popular,
            'categories' => Category::withCount('skills')->orderBy('name')->get(),
            'stats' => [
                'students' => User::students()->active()->count(),
                'listings' => SkillListing::active()->count(),
                'exchanges' => Exchange::whereIn('status', [Exchange::ACTIVE, Exchange::COMPLETED])->count(),
            ],
        ]);
    }

    public function about()
    {
        return Inertia::render('About');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function how()
    {
        return Inertia::render('HowItWorks');
    }

    public function assistant()
    {
        return view('pages.assistant');
    }
}
