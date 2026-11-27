<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

    /** Font Awesome icons for well-known categories (kept from the original frontend). */
    public const ICONS = [
        'programming' => 'fa-code',
        'uiux-design' => 'fa-pen-ruler',
        'digital-marketing' => 'fa-chart-line',
        'data-analysis' => 'fa-chart-pie',
        'languages' => 'fa-language',
        'video-editing' => 'fa-film',
        'music' => 'fa-music',
        'business' => 'fa-briefcase',
    ];

    public function getSlugAttribute(): string
    {
        return Str::slug($this->name);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }

    public function listings(): HasManyThrough
    {
        return $this->hasManyThrough(UserSkillListing::class, Skill::class);
    }

    public function icon(): string
    {
        return self::ICONS[$this->slug] ?? 'fa-star';
    }
}
