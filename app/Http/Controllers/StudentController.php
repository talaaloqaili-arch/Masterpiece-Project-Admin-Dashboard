<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use App\Services\MatchService;
use Illuminate\Http\Request;

/** Explore Students + student profiles (visible to signed-in users only). */
class StudentController extends Controller
{
    public function index(Request $request, MatchService $matches)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'matches' => ['nullable', 'boolean'],
        ]);
        $me = $request->user();
        $complementary = $matches->complementaryUserIds($me);

        $students = User::students()->active()
            ->where('id', '!=', $me->id)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhereHas('skills', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->when($filters['category'] ?? null, function ($q, $slug) {
                $category = Category::all()->first(fn (Category $item) => $item->slug === $slug);
                $q->whereHas('skills.category', fn ($q) => $category
                    ? $q->whereKey($category->id)
                    : $q->whereRaw('1 = 0'));
            })
            ->when($request->boolean('matches'), fn ($q) => $q->whereIn('id', $complementary))
            ->with(['knownSkills', 'wantedSkills'])
            ->withAvg('reviewsReceived', 'rating')
            ->orderBy('name')
            ->paginate(12)->withQueryString();

        return view('dashboard.students.index', [
            'students' => $students,
            'filters' => $filters,
            'complementary' => $complementary,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(User $user)
    {
        abort_if(! $user->is_active || $user->isAdmin(), 404);

        $user->loadAvg('reviewsReceived', 'rating')->loadCount('reviewsReceived');

        return view('dashboard.students.show', [
            'student' => $user,
            'known' => $user->listings()->offering()->with('skill.category')->get()->unique('skill_id'),
            'wanted' => $user->listings()->requesting()->with('skill.category')->get()->unique('skill_id'),
            'listings' => $user->listings()->active()->with('skill.category')->latest()->get(),
            'availability' => $user->availabilities()->get(),
            'reviews' => $user->reviewsReceived()->with('reviewer')->latest()->take(10)->get(),
        ]);
    }
}
