<?php

namespace App\Filament\Pages;

use App\Filament\Support\SmsPreview;
use App\Support\AppSettings;
use App\Support\CronStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Ρυθμίσεις';

    protected static ?string $title = 'Ρυθμίσεις';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(AppSettings::current());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Αποθήκευση')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $placeholders = '{name} όνομα · {date} ημερομηνία αλλαγής · {company} επωνυμία · {address} διεύθυνση · {filter_model} φίλτρο · {phone} τηλέφωνο · {months} μήνες';

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Αποστολέας')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('sms_sender')
                            ->label('Όνομα αποστολέα SMS')
                            ->required()
                            ->regex('/^([A-Za-z0-9]{1,11}|\+?\d{1,16})$/')
                            ->validationMessages(['regex' => 'Έως 11 λατινικά γράμματα ή ψηφία, χωρίς κενά (ή ένας αριθμός τηλεφώνου).'])
                            ->helperText('Αυτό βλέπει ο πελάτης ως αποστολέα, π.χ. AQUAPURE. Έως 11 λατινικά γράμματα/ψηφία, χωρίς κενά.'),
                        TextInput::make('company_name')
                            ->label('Επωνυμία στα μηνύματα')
                            ->required()
                            ->maxLength(40)
                            ->live(debounce: 500)
                            ->helperText('Μπαίνει όπου γράφεις {company} στα μηνύματα.'),
                        TextEntry::make('provider')
                            ->label('Ενεργός πάροχος SMS')
                            ->state(fn () => match (config('services.sms.driver')) {
                                'log' => 'Δοκιμή: τα SMS ΔΕΝ στέλνονται (SMS_DRIVER=log στο .env)',
                                'budgetsms' => 'BudgetSMS',
                                'smsgate' => 'SMSGate (Android κινητό)',
                                default => config('services.sms.driver'),
                            })
                            ->color(fn () => config('services.sms.driver') === 'log' ? 'danger' : 'success')
                            ->helperText('Αλλάζει μόνο από το αρχείο .env στον server.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Μηνύματα SMS')
                    ->description('Μπορείς να γράψεις ό,τι θέλεις. Οι λέξεις μέσα σε { } αντικαθίστανται αυτόματα: '.$placeholders.'.')
                    ->schema([
                        $this->templateField('customer_template', 'Μήνυμα στον πελάτη: Ελληνικά')
                            ->hint('Φεύγει 1 εβδομάδα πριν την αλλαγή'),
                        $this->templateField('customer_template_en', 'Μήνυμα στον πελάτη: English')
                            ->hint('Για πελάτες με γλώσσα English'),
                        $this->templateField('admin_template', 'Αντίγραφο προς τον admin'),
                    ]),

                Section::make('Αυτόματη αποστολή (cron)')
                    ->schema([
                        TextEntry::make('cron_url')
                            ->label('Διεύθυνση για WebCron')
                            ->state(fn () => CronStatus::url())
                            ->copyable()
                            ->copyMessage('Αντιγράφηκε')
                            ->fontFamily('mono')
                            ->extraAttributes(['style' => 'word-break: break-all']), // long URL, no spaces: wrap on phones
                        TextEntry::make('cron_last_run')
                            ->label('Τελευταία εκτέλεση')
                            ->state(fn () => ($run = CronStatus::lastRun())
                                ? $run['at']->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                    .' ('.($run['source'] === 'web' ? 'WebCron' : 'cron').')'
                                    .' · στάλθηκαν '.$run['sent'].', απέτυχαν '.$run['failed']
                                : 'Δεν έχει τρέξει ακόμα')
                            ->color(fn () => ($run = CronStatus::lastRun()) && $run['at']->gt(now()->subDays(2)) ? 'success' : 'danger'),
                    ]),

                Section::make('Τηλέφωνα')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TagsInput::make('admin_phones')
                            ->label('Κινητά admin που παίρνουν αντίγραφο')
                            ->placeholder('π.χ. 99123456 και Enter')
                            ->splitKeys(['Tab', ',', ';'])
                            ->nestedRecursiveRules(['regex:/^\+?[\d\s\-()]{8,20}$/'])
                            ->helperText('Κάθε αντίγραφο χρεώνεται σαν SMS. Άφησέ το κενό για ειδοποίηση μόνο στο καμπανάκι του panel.'),
                        TextInput::make('default_country_code')
                            ->label('Κωδικός χώρας')
                            ->prefix('+')
                            ->required()
                            ->regex('/^\d{1,4}$/')
                            ->helperText('Μπαίνει σε όσα κινητά γράφονται χωρίς +. 357 = Κύπρος, 30 = Ελλάδα.'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')
                ->label('Επαναφορά προεπιλογών')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Τα μηνύματα και τα τηλέφωνα θα γυρίσουν στις αρχικές τιμές.')
                ->action(function () {
                    AppSettings::reset();
                    $this->form->fill(AppSettings::current());

                    Notification::make()->title('Έγινε επαναφορά')->success()->send();
                }),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $data['admin_phones'] = array_values(array_filter(array_map('trim', $data['admin_phones'] ?? [])));

        AppSettings::save($data);

        Notification::make()->title('Οι ρυθμίσεις αποθηκεύτηκαν')->success()->send();
    }

    private function templateField(string $name, string $label): Textarea
    {
        return Textarea::make($name)
            ->label($label)
            ->required()
            ->maxLength(612)
            ->rows(3)
            ->autosize()
            ->live(debounce: 500)
            ->helperText(fn (?string $state) => $this->preview($state));
    }

    private function preview(?string $template): ?HtmlString
    {
        // The company name follows this page's field even before saving.
        config(['filters.company_name' => $this->data['company_name'] ?? config('filters.company_name')]);

        return SmsPreview::html($template);
    }
}
