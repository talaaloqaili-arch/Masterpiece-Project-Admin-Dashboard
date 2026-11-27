<?php

namespace App\Notifications\Channels;

use App\Models\User;
use Illuminate\Notifications\Notification;
use RuntimeException;

/**
 * Stores notifications in the custom `notifications` table (user_id + JSON data)
 * instead of Laravel's default polymorphic table.
 */
class UserDatabaseChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toDatabase')) {
            throw new RuntimeException('UserDatabaseChannel requires a User and a toDatabase() method.');
        }

        $notifiable->notifications()->create([
            'type' => class_basename($notification),
            'data' => $notification->toDatabase($notifiable),
        ]);
    }
}
