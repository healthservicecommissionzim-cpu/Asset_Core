<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssetAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public const RANK = ['info' => 1, 'warning' => 2, 'critical' => 3];

    public function __construct(public string $type, public string $severity, public string $title, public string $body, public string $url) {}

    /** In-app always; email and SMS follow each person's own settings. SMS is reserved for serious alerts. */
    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->notify_email && $notifiable->email) {
            $channels[] = 'mail';
        }
        $min = self::RANK[\App\Support\Settings::get('sms_min_severity', config('sms.min_severity'))] ?? 3;
        if ($notifiable->notify_sms && filled($notifiable->phone) && (self::RANK[$this->severity] ?? 1) >= $min) {
            $channels[] = SmsChannel::class;
        }
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(($this->severity === 'critical' ? '[Urgent] ' : '').$this->title)
            ->greeting("Hello {$notifiable->name},")
            ->line($this->body)
            ->action('Open in the asset system', $this->url)
            ->line('You can change how you are notified under your profile menu → Notification settings.');
    }

    public function toDatabase(object $notifiable): array
    {
        return ['type' => $this->type, 'severity' => $this->severity, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toSms(object $notifiable): string
    {
        return config('app.name').': '.$this->title;
    }
}
