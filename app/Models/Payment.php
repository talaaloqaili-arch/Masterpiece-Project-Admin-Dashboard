<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Payment extends Model
{
    public const PENDING = 'pending';

    public const PROCESSING = 'processing';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    public const REFUNDED = 'refunded';

    public const STATUSES = [self::PENDING, self::PROCESSING, self::COMPLETED, self::FAILED, self::REFUNDED];

    protected $fillable = [
        'payer_id', 'receiver_id', 'exchange_session_id', 'amount', 'currency',
        'payment_method', 'payment_provider', 'transaction_id', 'status',
        'paid_at', 'description', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function setStatusAttribute(string $status): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Choose a valid payment status.']);
        }

        $this->attributes['status'] = $status;
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function exchangeSession(): BelongsTo
    {
        return $this->belongsTo(ExchangeSession::class);
    }
}
