<?php

namespace App\Services\Sms;

use App\Models\Customer;
use App\Models\SmsMessage;
use Throwable;

/**
 * Sends an SMS through the configured gateway and records the outcome.
 */
class SmsService
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(string $to, string $body, string $recipientType, ?Customer $customer = null): SmsMessage
    {
        $to = self::normalizePhone($to);

        $record = new SmsMessage([
            'customer_id' => $customer?->id,
            'recipient_type' => $recipientType,
            'to' => $to,
            'body' => $body,
            'provider' => $this->gateway->name(),
        ]);

        try {
            $record->provider_message_id = $this->gateway->send($to, $body);
            $record->status = 'sent';
        } catch (Throwable $e) {
            report($e);
            $record->status = 'failed';
            $record->error = $e->getMessage();
        }

        $record->save();

        return $record;
    }

    /**
     * Characters and billed SMS parts for a text.
     * Plain Latin text: 160 chars in one SMS, 153 per part when longer. Greek/emoji: 70, then 67.
     *
     * @return array{text: string, chars: int, parts: int, unicode: bool}
     */
    public static function measure(string $text): array
    {
        $unicode = ! preg_match('/^[\x20-\x7E\r\n€£]*$/u', $text);
        $chars = mb_strlen($text);
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return [
            'text' => $text,
            'chars' => $chars,
            'parts' => $chars <= $single ? 1 : (int) ceil($chars / $multi),
            'unicode' => $unicode,
        ];
    }

    /**
     * Convert a local number (e.g. "99 123456") to E.164 ("+35799123456") using the default country code.
     */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^\d+]/', '', $phone);

        if (str_starts_with($phone, '+')) {
            return $phone;
        }

        if (str_starts_with($phone, '00')) {
            return '+'.substr($phone, 2);
        }

        $countryCode = (string) config('filters.default_country_code');

        // Already includes the country code, just without the "+".
        if (str_starts_with($phone, $countryCode) && strlen($phone) > 10) {
            return '+'.$phone;
        }

        return '+'.$countryCode.ltrim($phone, '0');
    }
}
