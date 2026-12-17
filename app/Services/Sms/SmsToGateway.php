<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * https://sms.to — provider commonly used in Greece / Cyprus.
 */
class SmsToGateway implements SmsGateway
{
    public function __construct(
        private string $apiKey,
        private ?string $senderId = null,
    ) {}

    public function send(string $to, string $message): ?string
    {
        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->post('https://api.sms.to/sms/send', array_filter([
                'to' => $to,
                'message' => $message,
                'sender_id' => $this->senderId,
            ]));

        if ($response->failed() || $response->json('success') === false) {
            throw new RuntimeException('SMS.to: '.($response->json('message') ?? $response->body()));
        }

        return $response->json('message_id');
    }

    public function name(): string
    {
        return 'smsto';
    }
}
