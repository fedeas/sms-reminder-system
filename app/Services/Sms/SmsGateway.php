<?php

namespace App\Services\Sms;

interface SmsGateway
{
    /**
     * Send a message and return the provider's message id (if any).
     *
     * @throws \RuntimeException when the provider rejects the message
     */
    public function send(string $to, string $message): ?string;

    public function name(): string;
}
