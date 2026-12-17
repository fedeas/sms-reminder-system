<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * https://sms-gate.app — free, open-source app that sends the SMS from an Android
 * phone's own SIM. Cheapest option when the SIM plan includes unlimited SMS.
 */
class SmsGateGateway implements SmsGateway
{
    public function __construct(
        private string $username,
        private string $password,
        private string $url = 'https://api.sms-gate.app/3rdparty/v1',
    ) {}

    public function send(string $to, string $message): ?string
    {
        $response = Http::withBasicAuth($this->username, $this->password)
            ->acceptJson()
            ->post(rtrim($this->url, '/').'/messages', [
                'textMessage' => ['text' => $message],
                'phoneNumbers' => [$to],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('SMSGate: '.($response->json('message') ?? $response->body()));
        }

        return $response->json('id');
    }

    public function name(): string
    {
        return 'smsgate';
    }
}
