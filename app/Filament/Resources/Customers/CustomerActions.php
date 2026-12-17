<?php

namespace App\Filament\Resources\Customers;

use App\Models\Customer;
use App\Services\FilterReminderService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Actions shared by the customers table and the edit page.
 */
class CustomerActions
{
    public static function markFiltersChanged(): Action
    {
        return Action::make('markFiltersChanged')
            ->label('Αλλάχτηκαν φίλτρα')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('success')
            ->modalHeading('Καταχώρηση αλλαγής φίλτρων')
            ->modalDescription('Ο κύκλος ξεκινά από την ημερομηνία αλλαγής και η επόμενη υπενθύμιση προγραμματίζεται αυτόματα.')
            ->schema([
                DatePicker::make('date')
                    ->label('Ημερομηνία αλλαγής')
                    ->default(today())
                    ->maxDate(today())
                    ->required(),
            ])
            ->action(function (Customer $record, array $data) {
                $record->markFiltersChanged(Carbon::parse($data['date']));

                Notification::make()
                    ->title('Καταχωρήθηκε η αλλαγή φίλτρων')
                    ->body('Επόμενη αλλαγή: '.$record->next_change_at->format('d/m/Y'))
                    ->success()
                    ->send();
            });
    }

    public static function sendReminderNow(): Action
    {
        return Action::make('sendReminderNow')
            ->label('Αποστολή SMS τώρα')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('warning')
            ->requiresConfirmation()
            // Shows exactly what goes out: the customer's own SMS or the Settings text in their language.
            ->modalDescription(fn (Customer $record, FilterReminderService $reminders) => new HtmlString(
                'Θα σταλεί τώρα στο '.e($record->phone).' ('.(Customer::LANGUAGES[$record->sms_language] ?? '').
                ($record->use_custom_message ? ', δικό του μήνυμα' : '').'):<br><em>'.e($reminders->messageFor($record)).'</em>'
            ))
            ->disabled(fn (Customer $record) => ! $record->next_change_at)
            ->action(function (Customer $record, FilterReminderService $reminders) {
                $reminders->remind($record)
                    ? Notification::make()->title('Το SMS στάλθηκε')->success()->send()
                    : Notification::make()->title('Η αποστολή απέτυχε')->body('Δες το ιστορικό SMS για λεπτομέρειες.')->danger()->send();
            });
    }
}
