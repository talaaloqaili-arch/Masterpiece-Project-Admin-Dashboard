<?php

namespace App\Services;

use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Support\Collection;

/** Finds complementary peers: they teach what I want to learn, and want what I can teach. */
class MatchService
{
    public function recommendedListings(User $user, int $limit = 6): Collection
    {
        $wanted = $user->listings()->requesting()->pluck('skill_id')->unique();
        if ($wanted->isEmpty()) {
            return collect();
        }
        $known = $user->listings()->offering()->pluck('skill_id')->unique();

        return SkillListing::query()
            ->active()
            ->where('listing_type', SkillListing::TYPE_OFFER)
            ->where('user_id', '!=', $user->id)
            ->whereIn('skill_id', $wanted)
            ->whereHas('user', fn ($q) => $q->active())
            ->with(['user', 'skill.category'])
            ->get()
            ->map(function (SkillListing $listing) use ($known) {
                // Score 2 when the owner also wants one of my skills (a true two-way match).
                $listing->match_score = UserSkillListing::where('user_id', $listing->user_id)
                    ->where('listing_type', UserSkillListing::TYPE_REQUEST)
                    ->whereIn('skill_id', $known)->exists() ? 2 : 1;

                return $listing;
            })
            ->sortByDesc('match_score')
            ->take($limit)
            ->values();
    }

    /** IDs of users who want to learn something I know and teach something I want. */
    public function complementaryUserIds(User $user): Collection
    {
        $mine = $user->listings()->get(['skill_id', 'listing_type']);
        $known = $mine->where('listing_type', UserSkillListing::TYPE_OFFER)->pluck('skill_id')->unique();
        $wanted = $mine->where('listing_type', UserSkillListing::TYPE_REQUEST)->pluck('skill_id')->unique();
        if ($known->isEmpty() || $wanted->isEmpty()) {
            return collect();
        }

        $teachMyWants = UserSkillListing::whereIn('skill_id', $wanted)->offering()->pluck('user_id');
        $wantMyKnown = UserSkillListing::whereIn('skill_id', $known)->requesting()->pluck('user_id');

        return $teachMyWants->intersect($wantMyKnown)->reject(fn ($id) => $id === $user->id)->unique()->values();
    }
}
