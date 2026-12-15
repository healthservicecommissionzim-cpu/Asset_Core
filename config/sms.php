<?php

return [
    // log (default, writes to storage/logs) | twilio | africastalking
    'driver' => env('SMS_DRIVER', 'log'),
    'default_country_code' => env('SMS_DEFAULT_COUNTRY', '263'),   // Zimbabwe: 0771234567 -> +263771234567
    'min_severity' => env('SMS_MIN_SEVERITY', 'critical'),         // info | warning | critical : SMS is only sent at or above this
    'sender' => env('SMS_SENDER', 'HSC'),

    'twilio' => ['sid' => env('TWILIO_SID'), 'token' => env('TWILIO_TOKEN'), 'from' => env('TWILIO_FROM')],
    'africastalking' => ['username' => env('AT_USERNAME'), 'api_key' => env('AT_API_KEY'), 'sandbox' => (bool) env('AT_SANDBOX', false)],
];
