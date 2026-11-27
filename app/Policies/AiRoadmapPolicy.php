<?php

namespace App\Policies;

use App\Models\AiRoadmap;
use App\Models\User;

class AiRoadmapPolicy
{
    public function update(User $user, AiRoadmap $roadmap): bool
    {
        return $user->id === $roadmap->user_id;
    }

    public function delete(User $user, AiRoadmap $roadmap): bool
    {
        return $user->id === $roadmap->user_id;
    }

    public function view(User $user, AiRoadmap $roadmap): bool
    {
        return $user->id === $roadmap->user_id;
    }
}
