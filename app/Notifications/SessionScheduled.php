<?php

namespace App\Notifications;

use App\Models\ExchangeSession;

class SessionScheduled extends SkillBridgeNotification
{
    public function __construct(public ExchangeSession $session, public bool $updated = false) {}

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->updated ? 'Session request updated' : 'New session request',
            'body' => 'Request to learn '.($this->session->skill?->name ?? 'a skill').' on '
                .$this->session->scheduled_at->format('D, M j \a\t H:i')
                .' ('.$this->session->duration_minutes.' min).',
            'url' => route('exchanges.show', $this->session->exchange_id).'#sessions',
            'icon' => 'fa-calendar-check',
        ];
    }
}
