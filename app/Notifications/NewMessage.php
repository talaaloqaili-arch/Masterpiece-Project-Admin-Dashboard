<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Support\Str;

class NewMessage extends SkillBridgeNotification
{
    public function __construct(public Message $message) {}

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New message from '.$this->message->sender->name,
            'body' => Str::limit($this->message->message, 120),
            'url' => route('exchanges.show', $this->message->exchange_id).'#messages',
            'icon' => 'fa-comment',
        ];
    }
}
