<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Filament\Support\SmsPreview;
use App\Models\Customer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Στοιχεία πελάτη')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Ονοματεπώνυμο')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true),
                        TextInput::make('phone')
                            ->label('Κινητό')
                            ->tel()
                            ->required()
                            ->regex('/^\+?[\d\s\-()]{8,20}$/')
                            ->helperText('Π.χ. 99123456 ή +35799123456'),
                        TextInput::make('email')
                            ->label('Email')
                            ->email(),
                        TextInput::make('address')
                            ->label('Διεύθυνση'),
                        Textarea::make('notes')
                            ->label('Σημειώσεις')
                            ->columnSpanFull(),
                    ]),

                Section::make('Φίλτρα & υπενθύμιση')
                    ->columns(2)
                    ->schema([
                        TextInput::make('filter_model')
                            ->label('Μοντέλο φίλτρου'),
                        DatePicker::make('last_filter_change_at')
                            ->label('Τελευταία αλλαγή / εγκατάσταση')
                            ->default(today())
                            ->maxDate(today())
                            ->required()
                            ->live(),
                        TextInput::make('interval_months')
                            ->label('Αλλαγή κάθε')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(36)
                            ->suffix('μήνες')
                            ->placeholder(fn () => (string) config('filters.interval_months'))
                            ->helperText(fn () => 'Κενό = προεπιλογή ('.config('filters.interval_months').' μήνες).')
                            ->live(onBlur: true),
                        DatePicker::make('next_change_override_at')
                            ->label('Ή συγκεκριμένη ημερομηνία επόμενης αλλαγής')
                            ->after('last_filter_change_at')
                            ->validationMessages(['after' => 'Πρέπει να είναι μετά την τελευταία αλλαγή.'])
                            ->helperText('Προαιρετικό. Μετράει αντί για τους μήνες, μόνο για αυτή την αλλαγή. Με το «Αλλάχτηκαν φίλτρα» ξαναμετράνε οι μήνες.')
                            ->live(),
                        Toggle::make('sms_enabled')
                            ->label('Αποστολή SMS υπενθύμισης')
                            ->default(true),
                        TextEntry::make('schedule')
                            ->label('Προγραμματισμός')
                            ->state(fn (Get $get, ?Customer $record) => self::schedule($get, $record)),
                    ]),

                Section::make('Μήνυμα SMS')
                    ->description('Ποιο μήνυμα παίρνει αυτός ο πελάτης: το κοινό από τις Ρυθμίσεις στη γλώσσα του, ή δικό του.')
                    ->columnSpanFull()
                    ->schema([
                        ToggleButtons::make('sms_language')
                            ->label('Γλώσσα')
                            ->options(Customer::LANGUAGES)
                            ->default('el')
                            ->inline()
                            ->required()
                            ->live(),
                        Toggle::make('use_custom_message')
                            ->label('Δικό του μήνυμα για αυτόν τον πελάτη')
                            ->live(),
                        Textarea::make('custom_message')
                            ->label('Μήνυμα')
                            ->visible(fn (Get $get) => $get('use_custom_message'))
                            ->required(fn (Get $get) => $get('use_custom_message'))
                            ->maxLength(612)
                            ->rows(3)
                            ->autosize()
                            ->live(debounce: 500)
                            ->helperText('Μπορείς να βάλεις και εδώ {name}, {date}, {company} κ.λπ.'),
                        TextEntry::make('sms_preview')
                            ->label('Θα σταλεί')
                            ->state(fn (Get $get) => self::preview($get)),
                    ]),
            ]);
    }

    /**
     * A customer built from the form as it is being filled in, with its dates worked out.
     */
    private static function draft(Get $get): Customer
    {
        $customer = new Customer([
            'name' => $get('name') ?: 'Πελάτης',
            'phone' => $get('phone'),
            'address' => $get('address'),
            'filter_model' => $get('filter_model'),
            'last_filter_change_at' => $get('last_filter_change_at') ?: null,
            'interval_months' => filled($get('interval_months')) ? (int) $get('interval_months') : null,
            'next_change_override_at' => $get('next_change_override_at') ?: null,
            'sms_language' => $get('sms_language') ?: 'el',
            'use_custom_message' => (bool) $get('use_custom_message'),
            'custom_message' => $get('custom_message'),
        ]);

        $customer->recalculateSchedule();

        return $customer;
    }

    /**
     * When the next change and the SMS fall, updated live while the dates are edited.
     */
    private static function schedule(Get $get, ?Customer $record): string
    {
        $customer = self::draft($get);

        if (! $customer->next_change_at) {
            return '-';
        }

        $text = 'Επόμενη αλλαγή: '.$customer->next_change_at->format('d/m/Y')
            .' · SMS στις: '.$customer->reminder_due_at->format('d/m/Y');

        $unchanged = $record?->next_change_at?->isSameDay($customer->next_change_at);

        return match (true) {
            $unchanged && $record->reminder_sent_at !== null => $text.' (στάλθηκε '.$record->reminder_sent_at->format('d/m/Y H:i').')',
            $customer->next_change_at->isBefore(today()) => $text.' (η ημερομηνία πέρασε, δεν θα σταλεί SMS)',
            $customer->reminder_due_at->isBefore(today()) => $text.' (θα σταλεί με το επόμενο cron)',
            default => $text,
        };
    }

    /**
     * The exact SMS this customer would get, built from the form as it is being filled in.
     */
    private static function preview(Get $get): HtmlString|string
    {
        $customer = self::draft($get);

        return SmsPreview::html($customer->reminderTemplate(), $customer, 'Κείμενο') ?? '-';
    }
}
