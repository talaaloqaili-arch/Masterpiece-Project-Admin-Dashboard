<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class UserSkillListing extends Model
{
    use HasFactory;

    protected $table = 'user_skill_listings';

    public const TYPE_OFFER = 'offer';

    public const TYPE_REQUEST = 'request';

    public const TYPES = [self::TYPE_OFFER, self::TYPE_REQUEST];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_INACTIVE];

    public const LEARNING = 'learning';

    public const KNOWN_LEVELS = ['beginner', 'intermediate', 'advanced', 'expert'];

    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected $fillable = [
        'user_id', 'skill_id', 'proficiency_level', 'title', 'description',
        'listing_type', 'status', 'day_of_week', 'start_time', 'end_time', 'timezone',
    ];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function category(): HasOneThrough
    {
        return $this->hasOneThrough(Category::class, Skill::class, 'id', 'id', 'skill_id', 'category_id');
    }

    public function exchanges(): HasMany
    {
        return $this->hasMany(Exchange::class, 'listing_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function getMorphClass(): string
    {
        return 'listing';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOffering(Builder $query): Builder
    {
        return $query->where('listing_type', self::TYPE_OFFER);
    }

    public function scopeRequesting(Builder $query): Builder
    {
        return $query->where('listing_type', self::TYPE_REQUEST);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isOffer(): bool
    {
        return $this->listing_type === self::TYPE_OFFER;
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day_of_week] ?? '—';
    }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5).' – '.substr($this->end_time, 0, 5);
    }
}
