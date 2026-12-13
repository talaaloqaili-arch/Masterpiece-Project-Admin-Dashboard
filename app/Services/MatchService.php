<?php

namespace App\Services;

use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Support\Collection;

/** Finds peers using active skill listings and reciprocal learning goals. */
class MatchService
{
    public function __construct(private MatchExplanationService $explanations) {}

    public function recommendedListings(User $user, int $limit = 6): Collection
    {
        $wanted = $user->listings()->active()->requesting()->pluck('skill_id')->unique();
        if ($wanted->isEmpty()) {
            return collect();
        }
        $known = $user->listings()->active()->offering()->pluck('skill_id')->unique();

        return SkillListing::query()
            ->active()
            ->where('listing_type', SkillListing::TYPE_OFFER)
            ->where('user_id', '!=', $user->id)
            ->whereIn('skill_id', $wanted)
            ->whereHas('user', fn ($q) => $q->students()->active())
            ->with(['user', 'skill.category'])
            ->get()
            ->map(function (SkillListing $listing) use ($known) {
                $listing->match_score = UserSkillListing::where('user_id', $listing->user_id)
                    ->active()
                    ->where('listing_type', UserSkillListing::TYPE_REQUEST)
                    ->whereIn('skill_id', $known)->exists() ? 2 : 1;

                return $listing;
            })
            ->sortByDesc('match_score')
            ->take($limit)
            ->values();
    }

    /**
     * @param  array{category_id?: int|null, skill_id?: int|null, min_score?: int|null, proficiency_level?: string|null, mutual_only?: bool, sort?: string|null}  $filters
     * @return Collection<int, array{
     *     user: User,
     *     score: int,
     *     is_mutual: bool,
     *     can_teach_you: Collection<int, UserSkillListing>,
     *     can_learn_from_you: Collection<int, UserSkillListing>,
     *     shared_categories: Collection<int, string>,
     *     explanation: string,
     *     offer_listing: UserSkillListing|null
     * }>
     */
    public function recommendedStudents(User $user, array $filters = [], int $limit = 12): Collection
    {
        $myListings = $user->listings()->active()->with('skill.category')->get();
        $myOffers = $myListings->where('listing_type', UserSkillListing::TYPE_OFFER)->unique('skill_id')->values();
        $myRequests = $myListings->where('listing_type', UserSkillListing::TYPE_REQUEST)->unique('skill_id')->values();
        $myWantedSkillIds = $myRequests->pluck('skill_id');
        $relevantSkillIds = $myOffers->pluck('skill_id')->merge($myWantedSkillIds)->unique()->values();

        if ($relevantSkillIds->isEmpty()) {
            return collect();
        }

        $candidates = User::students()
            ->active()
            ->where('id', '!=', $user->getKey())
            ->whereHas('listings', fn ($query) => $query->active()->whereIn('skill_id', $relevantSkillIds))
            ->with(['listings' => fn ($query) => $query->active()->with('skill.category')])
            ->get();

        $matches = $candidates->map(function (User $candidate) use ($myOffers, $myRequests, $myWantedSkillIds) {
            $candidateOffers = $candidate->listings
                ->where('listing_type', UserSkillListing::TYPE_OFFER)
                ->unique('skill_id')
                ->values();
            $candidateRequests = $candidate->listings
                ->where('listing_type', UserSkillListing::TYPE_REQUEST)
                ->unique('skill_id')
                ->values();

            $canTeachYou = $candidateOffers
                ->filter(fn (UserSkillListing $listing) => $myWantedSkillIds->contains($listing->skill_id))
                ->values();
            $canLearnFromYou = $myOffers
                ->filter(fn (UserSkillListing $listing) => $candidateRequests->contains('skill_id', $listing->skill_id))
                ->values();

            if ($canTeachYou->isEmpty() && $canLearnFromYou->isEmpty()) {
                return null;
            }

            $wantedCoverage = $myRequests->isEmpty()
                ? 0
                : $canTeachYou->count() / $myRequests->count();
            $knownCoverage = $myOffers->isEmpty()
                ? 0
                : $canLearnFromYou->count() / $myOffers->count();
            $isMutual = $canTeachYou->isNotEmpty() && $canLearnFromYou->isNotEmpty();
            $score = (int) round(min(100, 100 * (0.55 * $wantedCoverage + 0.45 * $knownCoverage)));

            $myCategories = $myOffers->concat($myRequests)
                ->map(fn (UserSkillListing $listing) => $listing->skill?->category?->name)
                ->filter()
                ->unique()
                ->values();
            $candidateCategories = $candidate->listings
                ->map(fn (UserSkillListing $listing) => $listing->skill?->category?->name)
                ->filter()
                ->unique();
            $sharedCategories = $myCategories->intersect($candidateCategories)->values();

            $learnFromNames = $canTeachYou->map(fn (UserSkillListing $listing) => $listing->skill->name)->unique()->values();
            $teachNames = $canLearnFromYou->map(fn (UserSkillListing $listing) => $listing->skill->name)->unique()->values();
            $explanation = match (true) {
                $isMutual => 'You can learn '.$learnFromNames->join(', ').
                    ' from this student, while they can learn '.$teachNames->join(', ').
                    ' from you.',
                $canTeachYou->isNotEmpty() => 'This student can teach you '.$learnFromNames->join(', ').
                    ', which matches your learning goals.',
                default => 'You can teach '.$teachNames->join(', ').
                    ', which matches this student’s learning goals.',
            };

            return [
                'user' => $candidate,
                'score' => $score,
                'is_mutual' => $isMutual,
                'can_teach_you' => $canTeachYou,
                'can_learn_from_you' => $canLearnFromYou,
                'shared_categories' => $sharedCategories,
                'explanation' => $explanation,
                'offer_listing' => $canTeachYou->first(),
            ];
        })->filter();

        if (isset($filters['category_id'])) {
            $matches = $matches->filter(fn (array $match) => $match['can_teach_you']
                ->concat($match['can_learn_from_you'])
                ->contains(fn (UserSkillListing $listing) => $listing->skill?->category_id === $filters['category_id']));
        }

        if (isset($filters['skill_id'])) {
            $matches = $matches->filter(fn (array $match) => $match['can_teach_you']
                ->concat($match['can_learn_from_you'])
                ->contains('skill_id', $filters['skill_id']));
        }

        if (isset($filters['proficiency_level'])) {
            $matches = $matches->filter(fn (array $match) => $match['can_teach_you']
                ->contains('proficiency_level', $filters['proficiency_level']));
        }

        if (isset($filters['min_score'])) {
            $matches = $matches->filter(fn (array $match) => $match['score'] >= $filters['min_score']);
        }

        if (($filters['mutual_only'] ?? false) === true) {
            $matches = $matches->where('is_mutual', true);
        }

        $sort = $filters['sort'] ?? 'best';
        $matches = $matches->sort(function (array $left, array $right) use ($sort) {
            if ($sort === 'recent') {
                $leftActive = $left['user']->last_active_at;
                $rightActive = $right['user']->last_active_at;

                if ($leftActive !== null || $rightActive !== null) {
                    if ($leftActive === null) {
                        return 1;
                    }

                    if ($rightActive === null) {
                        return -1;
                    }

                    $recent = $rightActive <=> $leftActive;
                    if ($recent !== 0) {
                        return $recent;
                    }
                }
            }

            if ($sort === 'best' && $left['is_mutual'] !== $right['is_mutual']) {
                return $right['is_mutual'] <=> $left['is_mutual'];
            }

            return $right['score'] <=> $left['score']
                ?: strcasecmp($left['user']->name, $right['user']->name);
        });

        return $this->explanations->generate($matches->take(max(1, $limit))->values());
    }

    /** IDs of users who want to learn something I know and teach something I want. */
    public function complementaryUserIds(User $user): Collection
    {
        $mine = $user->listings()->active()->get(['skill_id', 'listing_type']);
        $known = $mine->where('listing_type', UserSkillListing::TYPE_OFFER)->pluck('skill_id')->unique();
        $wanted = $mine->where('listing_type', UserSkillListing::TYPE_REQUEST)->pluck('skill_id')->unique();
        if ($known->isEmpty() || $wanted->isEmpty()) {
            return collect();
        }

        $teachMyWants = UserSkillListing::active()->whereIn('skill_id', $wanted)->offering()
            ->whereHas('user', fn ($query) => $query->students()->active())->pluck('user_id');
        $wantMyKnown = UserSkillListing::active()->whereIn('skill_id', $known)->requesting()
            ->whereHas('user', fn ($query) => $query->students()->active())->pluck('user_id');

        return $teachMyWants->intersect($wantMyKnown)
            ->reject(fn ($id) => (int) $id === (int) $user->id)
            ->unique()
            ->values();
    }
}
