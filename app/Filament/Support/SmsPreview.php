<?php

namespace App\Filament\Support;

use App\Models\Customer;
use App\Services\FilterReminderService;
use App\Services\Sms\SmsService;
use Illuminate\Support\HtmlString;

/**
 * Helper text under SMS fields: the message as the customer receives it, its length and billed SMS parts.
 */
class SmsPreview
{
    public static function html(?string $template, ?Customer $customer = null, string $label = 'Προεπισκόπηση'): ?HtmlString
    {
        if (blank($template)) {
            return null;
        }

        $customer ??= self::sampleCustomer();
        $measured = SmsService::measure(app(FilterReminderService::class)->render($template, $customer));

        return new HtmlString(sprintf(
            '%s: <em>%s</em><br><strong>%d χαρακτήρες · %d SMS</strong>%s',
            e($label),
            e($measured['text']),
            $measured['chars'],
            $measured['parts'],
            $measured['unicode'] ? ' (ελληνικά: 70 χαρακτήρες ανά SMS, αγγλικά: 160)' : '',
        ));
    }

    public static function sampleCustomer(): Customer
    {
        $sample = new Customer([
            'name' => 'Ανδρέας Γεωργίου',
            'phone' => '99123456',
            'address' => 'Λεωφ. Μακαρίου 10, Λευκωσία',
            'filter_model' => 'Osmosis RO-5',
        ]);
        $sample->next_change_at = today()->addDays(7);

        return $sample;
    }
}
