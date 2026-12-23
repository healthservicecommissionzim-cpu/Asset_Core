<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent immediately (not queued): the person is waiting for it. */
class TwoFactorCode extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return filled($notifiable->phone) ? ['mail', SmsChannel::class] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your sign-in code')->greeting("Hello {$notifiable->name},")
            ->line("Your sign-in code is **{$this->code}**. It expires in 10 minutes.")->line('If this was not you, tell the Super Admin.');
    }

    public function toSms(object $notifiable): string
    {
        return config('app.name')." sign-in code: {$this->code} (valid 10 min)";
    }
}
