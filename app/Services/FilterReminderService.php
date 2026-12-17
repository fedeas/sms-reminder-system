<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use App\Services\Sms\SmsService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class FilterReminderService
{
    public function __construct(private SmsService $sms) {}

    /**
     * Send the reminder to the customer and, at the same time, notify the admin(s).
     * Returns true when the customer's SMS was sent successfully.
     */
    public function remind(Customer $customer): bool
    {
        $message = $this->sms->send($customer->phone, $this->messageFor($customer), 'customer', $customer);

        if ($message->status !== 'sent') {
            // Leave reminder_sent_at empty so the next run retries; tell the admin in the panel.
            $this->notifyAdminsInPanel(
                $customer,
                'Αποτυχία SMS υπενθύμισης',
                "Δεν στάλθηκε SMS στον/στην {$customer->name}: {$message->error}",
                'danger',
            );

            return false;
        }

        $customer->forceFill(['reminder_sent_at' => now()])->saveQuietly();

        $adminBody = $this->render(config('filters.admin_template'), $customer);

        foreach (config('filters.admin_phones') as $adminPhone) {
            $this->sms->send($adminPhone, $adminBody, 'admin', $customer);
        }

        $this->notifyAdminsInPanel(
            $customer,
            'Στάλθηκε υπενθύμιση αλλαγής φίλτρων',
            "{$customer->name} ({$customer->phone}) — αλλαγή στις {$customer->next_change_at?->format('d/m/Y')}",
            'success',
        );

        return true;
    }

    /**
     * Remind every customer whose reminder date has arrived.
     *
     * @return array{sent: int, failed: int}
     */
    public function remindAllDue(): array
    {
        $result = ['sent' => 0, 'failed' => 0];

        Customer::dueForReminder()->each(function (Customer $customer) use (&$result) {
            $this->remind($customer) ? $result['sent']++ : $result['failed']++;
        });

        return $result;
    }

    /**
     * The exact text this customer will receive (their custom SMS or the template in their language).
     */
    public function messageFor(Customer $customer): string
    {
        return $this->render($customer->reminderTemplate(), $customer);
    }

    public function render(string $template, Customer $customer): string
    {
        return strtr($template, [
            '{name}' => $customer->name,
            '{phone}' => $customer->phone,
            '{address}' => $customer->address ?? '-',
            '{filter_model}' => $customer->filter_model ?? '-',
            '{date}' => $customer->next_change_at?->format('d/m/Y') ?? '-',
            '{months}' => (string) $customer->intervalMonths(),
            '{company}' => config('filters.company_name'),
        ]);
    }

    private function notifyAdminsInPanel(Customer $customer, string $title, string $body, string $status): void
    {
        $notification = Notification::make()
            ->title($title)
            ->body($body)
            ->status($status)
            ->actions([
                Action::make('view')
                    ->label('Προβολή πελάτη')
                    ->url(route('filament.admin.resources.customers.edit', $customer)),
            ])
            ->toDatabase();

        // notifyNow: Filament's database notifications are queued by default, and we don't want to require a queue worker.
        User::all()->each->notifyNow($notification);
    }
}
