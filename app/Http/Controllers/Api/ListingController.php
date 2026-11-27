<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SkillListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(SkillListing::TYPES)],
            'status' => ['nullable', Rule::in(SkillListing::STATUSES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $listings = SkillListing::query()
            ->with(['user:id,name', 'skill:id,name'])
            ->withCount('exchanges')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(
                fn ($query) => $query->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('skill', fn ($skill) => $skill->where('name', 'like', "%{$term}%"))
            ))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('listing_type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'data' => $listings->items(),
            'meta' => [
                'current_page' => $listings->currentPage(),
                'last_page' => $listings->lastPage(),
                'total' => $listings->total(),
            ],
        ]);
    }

    public function show(SkillListing $listing): JsonResponse
    {
        $listing->load(['user:id,name', 'skill:id,name'])->loadCount('exchanges');

        return response()->json(['data' => $listing]);
    }

    public function update(Request $request, SkillListing $listing): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(SkillListing::STATUSES)],
        ]);

        $listing->update(['status' => $data['status']]);

        return response()->json([
            'message' => 'Listing '.($listing->isActive() ? 'activated' : 'deactivated').'.',
            'data' => $listing->fresh()->load(['user:id,name', 'skill:id,name'])->loadCount('exchanges'),
        ]);
    }
    public function store(Request $request): JsonResponse
    {
        $allowedLevels = array_merge([SkillListing::LEARNING], SkillListing::KNOWN_LEVELS);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'listing_type' => ['required', Rule::in(SkillListing::TYPES)],
            'status' => ['sometimes', Rule::in(SkillListing::STATUSES)],
            'proficiency_level' => ['required', Rule::in($allowedLevels)],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $listing = SkillListing::create($validated);
        $listing->load(['user:id,name', 'skill:id,name'])->loadCount('exchanges');

        return response()->json([
            'message' => 'Listing created.',
            'data' => $listing,
        ], 201);
    }

    public function destroy(SkillListing $listing): JsonResponse
    {
        $listing->delete();

        return response()->json(null, 204);
    }
}
