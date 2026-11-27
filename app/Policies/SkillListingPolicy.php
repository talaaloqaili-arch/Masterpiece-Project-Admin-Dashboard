<?php

namespace App\Policies;

use App\Models\SkillListing;
use App\Models\User;

class SkillListingPolicy
{
    public function update(User $user, SkillListing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function delete(User $user, SkillListing $listing): bool
    {
        return $user->id === $listing->user_id || $user->isAdmin();
    }

    /** Only students may request an active listing that belongs to someone else. */
    public function requestExchange(User $user, SkillListing $listing): bool
    {
        return ! $user->isAdmin() && $user->id !== $listing->user_id && $listing->isActive();
    }
}
