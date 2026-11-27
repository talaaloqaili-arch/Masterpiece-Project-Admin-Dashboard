<?php

namespace App\Notifications;

use App\Notifications\Channels\UserDatabaseChannel;
use Illuminate\Notifications\Notification;

/** Base class: every SkillBridge notification is stored in the custom table. */
abstract class SkillBridgeNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return [UserDatabaseChannel::class];
    }

    /** @return array{title:string, body:string, url:?string, icon:string} */
    abstract public function toDatabase(object $notifiable): array;
}
