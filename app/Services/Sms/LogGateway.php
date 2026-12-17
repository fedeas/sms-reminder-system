<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Development driver: writes messages to the log instead of sending them.
 */
class LogGateway implements SmsGateway
{
    public function send(string $to, string $message): ?string
    {
        Log::info("[SMS to {$to}] {$message}");

        return null;
    }

    public function name(): string
    {
        return 'log';
    }
}
