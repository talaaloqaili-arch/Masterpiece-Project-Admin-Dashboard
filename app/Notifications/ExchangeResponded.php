<?php

namespace App\Notifications;

use App\Models\Exchange;

class ExchangeResponded extends SkillBridgeNotification
{
    public function __construct(public Exchange $exchange) {}

    public function toDatabase(object $notifiable): array
    {
        $accepted = $this->exchange->status === Exchange::ACTIVE;

        return [
            'title' => $accepted ? 'Exchange request accepted' : 'Exchange request declined',
            'body' => $this->exchange->recipient->name.($accepted ? ' accepted' : ' declined')
                .' your request for "'.$this->exchange->listing->title.'".',
            'url' => route('exchanges.show', $this->exchange),
            'icon' => $accepted ? 'fa-circle-check' : 'fa-circle-xmark',
        ];
    }
}
