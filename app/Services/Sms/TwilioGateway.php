<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioGateway implements SmsGateway
{
    public function __construct(
        private string $sid,
        private string $token,
        private string $from,
    ) {}

    public function send(string $to, string $message): ?string
    {
        $response = Http::asForm()
            ->withBasicAuth($this->sid, $this->token)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", [
                'To' => $to,
                'From' => $this->from,
                'Body' => $message,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Twilio: '.($response->json('message') ?? $response->body()));
        }

        return $response->json('sid');
    }

    public function name(): string
    {
        return 'twilio';
    }
}
