<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * https://www.budgetsms.net — HTTP API. Replies "OK <smsid>" or "ERR <code>" (always HTTP 200).
 */
class BudgetSmsGateway implements SmsGateway
{
    private const ERRORS = [
        1001 => 'δεν υπάρχει αρκετό υπόλοιπο',
        1002 => 'λάθος στοιχεία σύνδεσης (username / userid / handle)',
        1003 => 'ο λογαριασμός δεν είναι ενεργός',
        1004 => 'η IP του server δεν έχει προστεθεί στον λογαριασμό BudgetSMS',
        2003 => 'ο αποστολέας (from) ξεπερνά τους 11 χαρακτήρες',
        2004 => 'ο αποστολέας (from) είναι κενός ή άκυρος',
        2010 => 'λάθος μορφή αριθμού παραλήπτη',
        2011 => 'άκυρος αριθμός παραλήπτη',
        2012 => 'το μήνυμα είναι πολύ μεγάλο',
        3001 => 'δεν υπάρχει διαδρομή προς αυτή τη χώρα/δίκτυο',
        4002 => 'προσωρινό σφάλμα BudgetSMS, θα ξαναδοκιμάσει',
    ];

    public function __construct(
        private string $username,
        private string $userId,
        private string $handle,
        private string $from,
    ) {}

    public function send(string $to, string $message): ?string
    {
        try {
            $response = Http::timeout(20)->get('https://api.budgetsms.net/sendsms/', [
                'username' => $this->username,
                'userid' => $this->userId,
                'handle' => $this->handle,
                'msg' => $message,
                'from' => $this->from,
                'to' => ltrim($to, '+'), // BudgetSMS wants digits only: 35799123456
            ]);
        } catch (ConnectionException) {
            // The original message contains the request URL with the credentials: it would end up
            // in the SMS history, the panel notification and the log.
            throw new RuntimeException('BudgetSMS: δεν υπήρξε σύνδεση με τον server του BudgetSMS, θα ξαναδοκιμάσει');
        }

        $body = trim($response->body());

        if ($response->successful() && str_starts_with($body, 'OK')) {
            return explode(' ', $body)[1] ?? null;
        }

        $code = (int) (explode(' ', $body)[1] ?? 0);

        throw new RuntimeException('BudgetSMS: '.(self::ERRORS[$code] ?? $body ?: 'HTTP '.$response->status()));
    }

    public function name(): string
    {
        return 'budgetsms';
    }
}
