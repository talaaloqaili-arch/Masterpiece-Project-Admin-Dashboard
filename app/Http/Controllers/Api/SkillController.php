<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillRequest;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $search = $filters['search'] ?? $filters['q'] ?? null;
        $skills = Skill::query()
            ->with('category:id,name')
            ->withCount(['listings', 'users'])
            ->when($search, fn ($query, $term) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"))
            ))
            ->when($filters['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'data' => $skills->items(),
            'meta' => [
                'current_page' => $skills->currentPage(),
                'last_page' => $skills->lastPage(),
                'total' => $skills->total(),
            ],
        ]);
    }

    public function store(SkillRequest $request): JsonResponse
    {
        $skill = Skill::create($request->validated());
        $skill->load('category:id,name')->loadCount(['listings', 'users']);

        return response()->json([
            'message' => 'Skill created.',
            'data' => $skill,
        ], 201);
    }

    public function show(Skill $skill): JsonResponse
    {
        $skill->load('category:id,name')->loadCount(['listings', 'users']);

        return response()->json(['data' => $skill]);
    }

    public function update(SkillRequest $request, Skill $skill): JsonResponse
    {
        $skill->update($request->validated());
        $skill->load('category:id,name')->loadCount(['listings', 'users']);

        return response()->json([
            'message' => 'Skill updated.',
            'data' => $skill,
        ]);
    }

    public function destroy(Skill $skill): JsonResponse
    {
        if ($skill->listings()->exists()) {
            return response()->json([
                'message' => 'This skill is used by existing listings and cannot be deleted.',
            ], 409);
        }

        $skill->delete();

        return response()->json(null, 204);
    }
}
