<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exchange;
use App\Models\SkillListing;
use App\Models\User;

class PageController extends Controller
{
    public function home()
    {
        return view('pages.home', [
            'popular' => SkillListing::active()->with(['user', 'skill.category'])
                ->whereHas('user', fn ($q) => $q->active())->latest()->take(4)->get(),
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
        return view('pages.about');
    }

    public function how()
    {
        return view('pages.how');
    }

    public function assistant()
    {
        return view('pages.assistant');
    }
}
