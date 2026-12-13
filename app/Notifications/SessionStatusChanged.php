<?php

namespace App\Notifications;

use App\Models\ExchangeSession;

class SessionStatusChanged extends SkillBridgeNotification
{
    public function __construct(public ExchangeSession $session) {}

    public function toDatabase(object $notifiable): array
    {
        $status = match ($this->session->status) {
            ExchangeSession::ACCEPTED => 'accepted',
            ExchangeSession::REJECTED => 'declined',
            ExchangeSession::CANCELLED => 'cancelled',
            ExchangeSession::COMPLETED => 'completed',
            default => 'updated',
        };

        return [
            'title' => 'Session '.$status,
            'body' => ($this->session->skill?->name ?? 'Skill session').' · '
                .$this->session->scheduled_at->format('D, M j \a\t H:i'),
            'url' => route('exchanges.show', $this->session->exchange_id).'#sessions',
            'icon' => 'fa-calendar-check',
        ];
    }
}
