<?php

namespace App\Policies;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\User;

class ExchangeSessionPolicy
{
    public function respond(User $user, ExchangeSession $session): bool
    {
        return $session->teacher_id === $user->id
            && $session->requested_by_id !== $user->id
            && $session->exchange->status === Exchange::ACTIVE
            && $session->status === ExchangeSession::PENDING;
    }

    public function edit(User $user, ExchangeSession $session): bool
    {
        return $session->requested_by_id === $user->id
            && $session->exchange->status === Exchange::ACTIVE
            && $session->status === ExchangeSession::PENDING;
    }

    public function cancel(User $user, ExchangeSession $session): bool
    {
        if (! $session->exchange->isParticipant($user) || $session->exchange->status !== Exchange::ACTIVE) {
            return false;
        }

        return ($session->status === ExchangeSession::PENDING && $session->requested_by_id === $user->id)
            || ($session->status === ExchangeSession::ACCEPTED && $session->scheduled_at->isFuture());
    }

    public function complete(User $user, ExchangeSession $session): bool
    {
        return $session->exchange->isParticipant($user)
            && $session->exchange->status === Exchange::ACTIVE
            && $session->status === ExchangeSession::ACCEPTED
            && $session->scheduled_at->isPast();
    }
}
