<?php

namespace App\Policies;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\User;

class ExchangeSessionPolicy
{
    public function update(User $user, ExchangeSession $session): bool
    {
        return $session->exchange->isParticipant($user)
            && $session->exchange->status === Exchange::ACTIVE
            && $session->status === ExchangeSession::SCHEDULED;
    }
}
