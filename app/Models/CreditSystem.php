<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditSystem extends Model
{
    public const KIND_REQUEST = 'request';

    public const KIND_TRANSACTION = 'transaction';

    public const KINDS = [self::KIND_REQUEST, self::KIND_TRANSACTION];

    protected $table = 'credit_system';

    protected $fillable = [
        'user_id', 'exchange_session_id', 'entry_kind', 'amount', 'type',
        'description', 'status', 'reviewed_by', 'review_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExchangeSession::class, 'exchange_session_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
