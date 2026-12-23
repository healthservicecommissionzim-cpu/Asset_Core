<?php

namespace App\Channels;

use App\Services\SmsSender;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private SmsSender $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (blank($notifiable->phone)) {
            return;
        }
        $this->sms->send($notifiable->phone, $notification->toSms($notifiable));
    }
}
