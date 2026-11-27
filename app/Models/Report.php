<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Report extends Model
{
    public const STATUSES = ['pending', 'reviewed', 'resolved', 'dismissed'];

    /** Morph aliases stored in reportable_type (registered in AppServiceProvider). */
    public const REPORTABLE_TYPES = [
        'user' => User::class,
        'listing' => UserSkillListing::class,
        'message' => Message::class,
        'review' => Review::class,
    ];

    protected $fillable = ['reporter_id', 'reportable_type', 'reportable_id', 'reason', 'description', 'status'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }
}
