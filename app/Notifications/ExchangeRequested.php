<?php

namespace App\Notifications;

use App\Models\Exchange;

class ExchangeRequested extends SkillBridgeNotification
{
    public function __construct(public Exchange $exchange) {}

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New exchange request',
            'body' => $this->exchange->requester->name.' wants to exchange skills for "'.$this->exchange->listing->title.'".',
            'url' => route('exchanges.show', $this->exchange),
            'icon' => 'fa-right-left',
        ];
    }
}
