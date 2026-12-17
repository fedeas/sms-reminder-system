<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Filament\Resources\SmsMessages\Pages\ListSmsMessages;
use App\Models\Customer;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsService;
use App\Support\AppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{to: string, message: string}> */
    public array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $sent = &$this->sent;
        $this->app->instance(SmsGateway::class, new class($sent) implements SmsGateway
        {
            public function __construct(private array &$sent) {}

            public function send(string $to, string $message): ?string
            {
                $this->sent[] = ['to' => $to, 'message' => $message];

                return null;
            }

            public function name(): string
            {
                return 'fake';
            }
        });
    }

    public function test_messages_and_phones_saved_in_the_panel_are_used_for_reminders(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Settings::class)
            ->fillForm([
                'customer_template' => 'Γεια σου {name}! Αλλαγή φίλτρων στις {date}.',
                'customer_template_en' => 'Hi {name}! Filter change on {date}.',
                'admin_template' => 'Πελάτης {name} {phone}',
                'admin_phones' => ['99 111222'],
                'default_country_code' => '357',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        Storage::disk('local')->assertExists('settings-testing.json');

        Carbon::setTestNow('2026-11-08 10:00');
        Customer::create(['name' => 'Μαρία', 'phone' => '99123456', 'last_filter_change_at' => '2026-03-15']);

        $this->artisan('filters:send-reminders');

        $this->assertSame('+35799123456', $this->sent[0]['to']);
        $this->assertSame('Γεια σου Μαρία! Αλλαγή φίλτρων στις 15/11/2026.', $this->sent[0]['message']);
        $this->assertSame('+35799111222', $this->sent[1]['to']);
        $this->assertSame('Πελάτης Μαρία 99123456', $this->sent[1]['message']);

        Customer::create(['name' => 'John', 'phone' => '99654321', 'last_filter_change_at' => '2026-03-15', 'sms_language' => 'en']);
        $this->artisan('filters:send-reminders');

        $this->assertSame('Hi John! Filter change on 15/11/2026.', $this->sent[2]['message']);
    }

    public function test_sender_and_company_name_are_set_from_the_panel(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Settings::class)
            ->fillForm([
                'sms_sender' => 'AQUAPURE',
                'company_name' => 'AQUAPURE',
                'customer_template' => '{company}: {name}, αλλαγή φίλτρων στις {date}.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('AQUAPURE', config('services.sms.budgetsms.from'));

        Carbon::setTestNow('2026-11-08 10:00');
        Customer::create(['name' => 'Μαρία', 'phone' => '99123456', 'last_filter_change_at' => '2026-03-15']);
        $this->artisan('filters:send-reminders');

        $this->assertSame('AQUAPURE: Μαρία, αλλαγή φίλτρων στις 15/11/2026.', $this->sent[0]['message']);
    }

    public function test_sender_name_must_fit_sms_rules(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Settings::class)
            ->fillForm(['sms_sender' => 'ΑΡΣΙΝΟΗ ΦΙΛΤΡΑ'])
            ->call('save')
            ->assertHasFormErrors(['sms_sender' => 'regex']);
    }

    public function test_sms_history_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $message = SmsMessage::create([
            'recipient_type' => 'customer', 'to' => '+35799123456', 'body' => 'x', 'status' => 'sent', 'provider' => 'log',
        ]);

        Livewire::test(ListSmsMessages::class)
            ->callTableAction('delete', $message);

        $this->assertModelMissing($message);
    }

    public function test_saved_settings_survive_a_new_request(): void
    {
        AppSettings::save(['customer_template' => 'Νέο κείμενο {name}', 'default_country_code' => '357']);

        config(['filters.customer_template' => 'something else']);
        AppSettings::apply(); // what AppServiceProvider does on every request

        $this->assertSame('Νέο κείμενο {name}', config('filters.customer_template'));
    }

    public function test_reset_restores_the_defaults(): void
    {
        $default = config('filters.customer_template');
        AppSettings::save(['customer_template' => 'Προσωρινό']);

        AppSettings::reset();

        $this->assertSame($default, config('filters.customer_template'));
        Storage::disk('local')->assertMissing('settings-testing.json');
    }

    public function test_template_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Settings::class)
            ->fillForm(['customer_template' => ''])
            ->call('save')
            ->assertHasFormErrors(['customer_template' => 'required']);
    }

    public function test_cypriot_numbers_are_normalized(): void
    {
        config(['filters.default_country_code' => '357']);

        $this->assertSame('+35799123456', SmsService::normalizePhone('99 123456'));
        $this->assertSame('+35799123456', SmsService::normalizePhone('99-123-456'));
        $this->assertSame('+35799123456', SmsService::normalizePhone('35799123456'));
        $this->assertSame('+35799123456', SmsService::normalizePhone('0035799123456'));
        $this->assertSame('+35799123456', SmsService::normalizePhone('+357 99 123456'));
    }

    public function test_sms_parts_are_counted(): void
    {
        $this->assertSame(['chars' => 70, 'parts' => 1], array_intersect_key(SmsService::measure(str_repeat('α', 70)), ['chars' => 0, 'parts' => 0]));
        $this->assertSame(2, SmsService::measure(str_repeat('α', 71))['parts']);
        $this->assertSame(1, SmsService::measure(str_repeat('a', 160))['parts']);
        $this->assertSame(2, SmsService::measure(str_repeat('a', 161))['parts']);
    }

    public function test_greek_text_is_sent_as_written(): void
    {
        $message = app(SmsService::class)->send('99123456', 'Γεια σας από τη Λευκωσία', 'customer');

        $this->assertSame('Γεια σας από τη Λευκωσία', $this->sent[0]['message']);
        $this->assertSame('Γεια σας από τη Λευκωσία', $message->body);
    }
}
