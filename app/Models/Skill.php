<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Skill extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'name', 'description'];

    public function getSlugAttribute(): string
    {
        return Str::slug($this->name);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(UserSkillListing::class);
    }

    public function userSkillListings(): HasMany
    {
        return $this->hasMany(UserSkillListing::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_skill_listings')
            ->withPivot(['id', 'proficiency_level', 'listing_type', 'status', 'title'])
            ->withTimestamps()
            ->distinct();
    }

    public function roadmaps(): HasMany
    {
        return $this->hasMany(AiRoadmap::class);
    }
}
