<?php

namespace App\Notifications;

use App\Models\Payment;

class PaymentStatusChanged extends SkillBridgeNotification
{
    public function __construct(
        public Payment $payment,
        public string $title,
        public string $body,
        public string $icon = 'fa-credit-card',
    ) {}

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->payment->exchange_id ? route('exchanges.show', $this->payment->exchange_id) : null,
            'icon' => $this->icon,
        ];
    }
}
