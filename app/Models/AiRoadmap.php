<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRoadmap extends Model
{
    protected $fillable = [
        'user_id',
        'skill_id',
        'current_level',
        'target_level',
        'hours_per_week',
        'duration_weeks',
        'goal',
        'title',
        'description',
        'steps',
    ];

    protected function casts(): array
    {
        return ['steps' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    /** Steps sorted by their "order" key. */
    public function orderedSteps(): array
    {
        $steps = $this->steps ?? [];
        usort($steps, fn ($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));

        return $steps;
    }
}
