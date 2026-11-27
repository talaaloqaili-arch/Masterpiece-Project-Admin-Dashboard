<?php

namespace App\Notifications;

use App\Models\Exchange;
use App\Models\User;

/** Sent when an exchange is completed or cancelled by the other participant. */
class ExchangeStatusChanged extends SkillBridgeNotification
{
    public function __construct(public Exchange $exchange, public User $actor) {}

    public function toDatabase(object $notifiable): array
    {
        $completed = $this->exchange->status === Exchange::COMPLETED;

        return [
            'title' => $completed ? 'Exchange completed' : 'Exchange cancelled',
            'body' => $this->actor->name.($completed ? ' marked' : ' cancelled').' "'.$this->exchange->listing->title.'"'
                .($completed ? ' as completed. Leave a review!' : '.'),
            'url' => route('exchanges.show', $this->exchange),
            'icon' => $completed ? 'fa-trophy' : 'fa-ban',
        ];
    }
}
