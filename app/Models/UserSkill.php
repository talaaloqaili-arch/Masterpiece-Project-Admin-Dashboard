<?php

namespace App\Models;

class UserSkill extends UserSkillListing
{
    public function isWanted(): bool
    {
        return $this->listing_type === self::TYPE_REQUEST;
    }
}
