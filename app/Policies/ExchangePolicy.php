<?php

namespace App\Policies;

use App\Models\Exchange;
use App\Models\User;

class ExchangePolicy
{
    public function view(User $user, Exchange $exchange): bool
    {
        return $exchange->isParticipant($user) || $user->isAdmin();
    }

    /** Accept / reject: only the listing owner (recipient) while pending. */
    public function respond(User $user, Exchange $exchange): bool
    {
        return $user->id === $exchange->recipient_id && $exchange->status === Exchange::PENDING;
    }

    public function complete(User $user, Exchange $exchange): bool
    {
        return $exchange->isParticipant($user) && $exchange->status === Exchange::ACTIVE;
    }

    public function cancel(User $user, Exchange $exchange): bool
    {
        return $exchange->isParticipant($user) && $exchange->hasStatus(Exchange::PENDING, Exchange::ACTIVE);
    }

    /** Private messages: participants only (admins cannot read them through the UI). */
    public function message(User $user, Exchange $exchange): bool
    {
        return $exchange->isParticipant($user);
    }

    public function schedule(User $user, Exchange $exchange): bool
    {
        return $exchange->isParticipant($user) && $exchange->status === Exchange::ACTIVE;
    }

    public function review(User $user, Exchange $exchange): bool
    {
        return $exchange->isParticipant($user) && $exchange->status === Exchange::COMPLETED;
    }
}
