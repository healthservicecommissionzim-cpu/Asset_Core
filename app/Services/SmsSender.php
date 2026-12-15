<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Sends one SMS through the configured provider. Throws on failure so queued jobs retry. */
class SmsSender
{
    /** 0771234567 / +263 77 123 4567 / 263771234567 -> +263771234567 */
    public static function normalize(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }
        $p = preg_replace('/[^\d+]/', '', $phone);
        return match (true) {
            str_starts_with($p, '+') => $p,
            str_starts_with($p, '00') => '+'.substr($p, 2),
            str_starts_with($p, '0') => '+'.config('sms.default_country_code').substr($p, 1),
            default => '+'.$p,
        };
    }

    public function send(string $to, string $text): void
    {
        $to = self::normalize($to);
        $text = mb_substr($text, 0, 300);

        match (config('sms.driver')) {
            'twilio' => $this->twilio($to, $text),
            'africastalking' => $this->africasTalking($to, $text),
            default => Log::info("[SMS to {$to}] {$text}"),
        };
    }

    private function twilio(string $to, string $text): void
    {
        $c = config('sms.twilio');
        Http::asForm()->withBasicAuth($c['sid'], $c['token'])
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$c['sid']}/Messages.json", ['To' => $to, 'From' => $c['from'], 'Body' => $text])
            ->throw();
    }

    private function africasTalking(string $to, string $text): void
    {
        $c = config('sms.africastalking');
        $host = $c['sandbox'] ? 'api.sandbox.africastalking.com' : 'api.africastalking.com';
        $payload = ['username' => $c['username'], 'to' => $to, 'message' => $text];
        if (! $c['sandbox'] && filled(config('sms.sender'))) {
            $payload['from'] = config('sms.sender');
        }
        $res = Http::asForm()->withHeaders(['apiKey' => $c['api_key'], 'Accept' => 'application/json'])->post("https://{$host}/version1/messaging", $payload)->throw();

        $status = $res->json('SMSMessageData.Recipients.0.status');
        if ($status && $status !== 'Success') {
            throw new RuntimeException("SMS not accepted: {$status}");
        }
    }
}
