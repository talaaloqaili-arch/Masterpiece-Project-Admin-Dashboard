<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CreditRequest extends CreditSystem
{
    public const TYPE = 'teaching_request';

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const STATUSES = [self::PENDING, self::APPROVED, self::REJECTED];

    protected static function booted(): void
    {
        static::addGlobalScope('entry_kind', fn (Builder $query) => $query->where('entry_kind', self::KIND_REQUEST));
        static::creating(fn (self $request) => $request->entry_kind = self::KIND_REQUEST);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(CreditTransaction::class, 'exchange_session_id', 'exchange_session_id')
            ->where('user_id', $this->user_id)
            ->where('type', CreditTransaction::TEACHING_REWARD);
    }
}
