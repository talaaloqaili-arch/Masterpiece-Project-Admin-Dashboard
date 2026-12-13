<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExchangeSession extends Model
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const SCHEDULED = self::ACCEPTED;

    public const STATUSES = [self::PENDING, self::ACCEPTED, self::REJECTED, self::CANCELLED, self::COMPLETED];

    protected $fillable = [
        'exchange_id', 'skill_id', 'teacher_id', 'learner_id', 'scheduled_at',
        'requested_by_id', 'duration_minutes', 'status', 'meeting_link', 'notes',
    ];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'duration_minutes' => 'integer'];
    }

    public function exchange(): BelongsTo
    {
        return $this->belongsTo(Exchange::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function adminActions(): HasMany
    {
        return $this->hasMany(ExchangeSessionAdminAction::class)->latest();
    }

    public function creditRequest(): HasOne
    {
        return $this->hasOne(CreditRequest::class);
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creditSystemEntries(): HasMany
    {
        return $this->hasMany(CreditSystem::class);
    }
}
