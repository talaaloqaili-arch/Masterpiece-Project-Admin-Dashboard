<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeSessionAdminAction extends Model
{
    protected $fillable = [
        'exchange_session_id',
        'admin_id',
        'from_status',
        'to_status',
        'reason',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExchangeSession::class, 'exchange_session_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
