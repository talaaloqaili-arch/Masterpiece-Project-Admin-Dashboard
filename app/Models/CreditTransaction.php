<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CreditTransaction extends CreditSystem
{
    public const SIGNUP_BONUS = 'signup_bonus';

    public const LEARNING_CHARGE = 'learning_charge';

    public const LEARNING_REFUND = 'learning_refund';

    public const TEACHING_REWARD = 'teaching_reward';

    protected static function booted(): void
    {
        static::addGlobalScope('entry_kind', fn (Builder $query) => $query->where('entry_kind', self::KIND_TRANSACTION));
        static::creating(function (self $transaction) {
            $transaction->entry_kind = self::KIND_TRANSACTION;
            $transaction->status ??= 'completed';
        });
    }

    public function creditRequest(): HasOne
    {
        return $this->hasOne(CreditRequest::class, 'exchange_session_id', 'exchange_session_id')
            ->where('user_id', $this->user_id)
            ->where('type', CreditRequest::TYPE);
    }
}
