<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Models\Customer;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\Sms\BudgetSmsGateway;
use App\Services\Sms\SmsGateGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsService;
use App\Support\CronStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class FilterRemindersTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{to: string, message: string}> */
    private array $sent = [];

    private bool $failCustomerSms = false;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        config([
            'filters.interval_months' => 8,
            'filters.reminder_days_before' => 7,
            'filters.default_country_code' => '30',
            'filters.admin_phones' => ['6900000000'],
        ]);

        $this->app->instance(SmsGateway::class, new class($this) implements SmsGateway
        {
            public function __construct(private FilterRemindersTest $test) {}

            public function send(string $to, string $message): ?string
            {
                return $this->test->recordSms($to, $message);
            }

            public function name(): string
            {
                return 'fake';
            }
        });
    }

    public function recordSms(string $to, string $message): string
    {
        if ($this->failCustomerSms && $to !== '+306900000000') {
            throw new RuntimeException('provider down');
        }

        $this->sent[] = ['to' => $to, 'message' => $message];

        return 'msg-'.count($this->sent);
    }

    private function customerChangedOn(string $date): Customer
    {
        return Customer::create([
            'name' => 'Γιάννης Παπαδόπουλος',
            'phone' => '694 123 4567',
            'address' => 'Ερμού 1',
            'last_filter_change_at' => $date,
        ]);
    }

    public function test_schedule_is_eight_months_minus_one_week(): void
    {
        $customer = $this->customerChangedOn('2026-03-15');

        $this->assertSame('2026-11-15', $customer->next_change_at->toDateString());
        $this->assertSame('2026-11-08', $customer->reminder_due_at->toDateString());
    }

    public function test_nothing_is_sent_before_the_reminder_date(): void
    {
        Carbon::setTestNow('2026-11-07 10:00');
        $this->customerChangedOn('2026-03-15');

        $this->artisan('filters:send-reminders')->assertSuccessful();

        $this->assertSame([], $this->sent);
    }

    public function test_customer_and_admin_are_notified_together_once(): void
    {
        User::factory()->create();
        Carbon::setTestNow('2026-11-08 10:00');
        $customer = $this->customerChangedOn('2026-03-15');

        $this->artisan('filters:send-reminders')->assertSuccessful();

        $this->assertCount(2, $this->sent);
        $this->assertSame('+306941234567', $this->sent[0]['to']);
        $this->assertStringContainsString('15/11/2026', $this->sent[0]['message']);
        $this->assertSame('+306900000000', $this->sent[1]['to']);
        $this->assertStringContainsString('Γιάννης Παπαδόπουλος', $this->sent[1]['message']);
        $this->assertNotNull($customer->fresh()->reminder_sent_at);
        $this->assertSame(1, User::first()->notifications()->count());

        // Running again the same or the next day must not resend.
        Carbon::setTestNow('2026-11-09 10:00');
        $this->artisan('filters:send-reminders');
        $this->assertCount(2, $this->sent);
    }

    public function test_failed_sms_is_retried_on_the_next_run(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $customer = $this->customerChangedOn('2026-03-15');

        $this->failCustomerSms = true;
        $this->artisan('filters:send-reminders');

        $this->assertNull($customer->fresh()->reminder_sent_at);
        $this->assertDatabaseHas('sms_messages', ['customer_id' => $customer->id, 'status' => 'failed']);
        $this->assertSame([], $this->sent, 'admin SMS is only sent once the customer was reached');

        $this->failCustomerSms = false;
        $this->artisan('filters:send-reminders');

        $this->assertNotNull($customer->fresh()->reminder_sent_at);
        $this->assertCount(2, $this->sent);
    }

    public function test_marking_filters_changed_starts_a_new_cycle(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $customer = $this->customerChangedOn('2026-03-15');
        $this->artisan('filters:send-reminders');

        Carbon::setTestNow('2026-11-14 12:00');
        $customer->markFiltersChanged();

        $customer->refresh();
        $this->assertSame('2027-07-14', $customer->next_change_at->toDateString());
        $this->assertSame('2027-07-07', $customer->reminder_due_at->toDateString());
        $this->assertNull($customer->reminder_sent_at);
    }

    public function test_nothing_is_sent_once_the_change_date_has_passed(): void
    {
        Carbon::setTestNow('2026-11-16 10:00'); // change date was 15/11
        $this->customerChangedOn('2026-03-15');

        $this->artisan('filters:send-reminders');

        $this->assertSame([], $this->sent);
    }

    public function test_a_missed_reminder_is_still_sent_up_to_the_change_date(): void
    {
        Carbon::setTestNow('2026-11-15 10:00'); // cron did not run on 8/11, change date is today
        $this->customerChangedOn('2026-03-15');

        $this->artisan('filters:send-reminders');

        $this->assertCount(2, $this->sent);
    }

    public function test_english_customers_get_the_english_text(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $this->customerChangedOn('2026-03-15')->update(['sms_language' => 'en', 'name' => 'John Smith']);

        $this->artisan('filters:send-reminders');

        $this->assertStringContainsString('Dear John Smith, your water filters are due for replacement on 15/11/2026', $this->sent[0]['message']);
    }

    public function test_a_custom_message_replaces_the_shared_text(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $this->customerChangedOn('2026-03-15')->update([
            'sms_language' => 'en',
            'use_custom_message' => true,
            'custom_message' => 'Γεια σου {name}, έρχομαι στις {date}.',
        ]);

        $this->artisan('filters:send-reminders');

        $this->assertSame('Γεια σου Γιάννης Παπαδόπουλος, έρχομαι στις 15/11/2026.', $this->sent[0]['message']);
    }

    public function test_send_now_uses_the_customers_own_message(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customerChangedOn('2026-03-15');
        $customer->update(['use_custom_message' => true, 'custom_message' => 'Ειδικό μήνυμα για {name}']);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->callAction('sendReminderNow');

        $this->assertSame('Ειδικό μήνυμα για Γιάννης Παπαδόπουλος', $this->sent[0]['message']);
    }

    public function test_language_and_custom_message_are_saved_from_the_customer_form(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customerChangedOn('2026-03-15');

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['sms_language' => 'en', 'use_custom_message' => true, 'custom_message' => 'Hi {name}'])
            ->call('save')
            ->assertHasNoFormErrors();

        $customer->refresh();
        $this->assertSame('en', $customer->sms_language);
        $this->assertTrue($customer->use_custom_message);
        $this->assertSame('Hi {name}', $customer->custom_message);
    }

    public function test_custom_message_is_required_when_switched_on(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customerChangedOn('2026-03-15');

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['use_custom_message' => true, 'custom_message' => ''])
            ->call('save')
            ->assertHasFormErrors(['custom_message' => 'required']);
    }

    public function test_a_customer_can_have_their_own_interval(): void
    {
        $customer = Customer::create([
            'name' => 'Νίκος', 'phone' => '99123456', 'last_filter_change_at' => '2026-03-15', 'interval_months' => 6,
        ]);

        $this->assertSame('2026-09-15', $customer->next_change_at->toDateString());
        $this->assertSame('2026-09-08', $customer->reminder_due_at->toDateString());

        $customer->update(['interval_months' => null]);
        $this->assertSame('2026-11-15', $customer->fresh()->next_change_at->toDateString());
    }

    public function test_a_specific_date_replaces_the_months_for_one_cycle_only(): void
    {
        Carbon::setTestNow('2026-12-01 10:00');
        $customer = $this->customerChangedOn('2026-03-15');
        $customer->update(['next_change_override_at' => '2026-12-20']);

        $customer->refresh();
        $this->assertSame('2026-12-20', $customer->next_change_at->toDateString());
        $this->assertSame('2026-12-13', $customer->reminder_due_at->toDateString());

        Carbon::setTestNow('2026-12-13 10:00');
        $this->artisan('filters:send-reminders');
        $this->assertStringContainsString('20/12/2026', $this->sent[0]['message']);

        // After the change, the next cycle counts months again.
        $customer->markFiltersChanged(Carbon::parse('2026-12-20'));
        $customer->refresh();
        $this->assertNull($customer->next_change_override_at);
        $this->assertSame('2027-08-20', $customer->next_change_at->toDateString());
    }

    public function test_moving_the_date_after_the_sms_was_sent_re_arms_the_reminder(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $customer = $this->customerChangedOn('2026-03-15');
        $this->artisan('filters:send-reminders');
        $this->assertNotNull($customer->fresh()->reminder_sent_at);

        $customer->fresh()->update(['next_change_override_at' => '2027-01-10']);

        $this->assertNull($customer->fresh()->reminder_sent_at);
    }

    public function test_schedule_fields_are_saved_from_the_customer_form(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customerChangedOn('2026-03-15');

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['interval_months' => 4, 'next_change_override_at' => '2026-03-01'])
            ->call('save')
            ->assertHasFormErrors(['next_change_override_at' => 'after'])
            ->fillForm(['next_change_override_at' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2026-07-15', $customer->fresh()->next_change_at->toDateString());
    }

    public function test_the_webcron_url_sends_due_reminders_only_with_the_right_token(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $this->customerChangedOn('2026-03-15');

        $this->get('/cron/wrong-token')->assertNotFound();
        $this->assertSame([], $this->sent);

        $this->get('/cron/'.CronStatus::token())->assertOk()->assertSee('Sent: 1');
        $this->assertCount(2, $this->sent);
        $this->assertSame('web', CronStatus::lastRun()['source']);

        // A second call the same day sends nothing new.
        $this->get('/cron/'.CronStatus::token())->assertOk()->assertSee('Sent: 0');
        $this->assertCount(2, $this->sent);
    }

    public function test_customers_with_sms_disabled_are_skipped(): void
    {
        Carbon::setTestNow('2026-11-08 10:00');
        $this->customerChangedOn('2026-03-15')->update(['sms_enabled' => false]);

        $this->artisan('filters:send-reminders');

        $this->assertSame([], $this->sent);
    }

    public function test_smsgate_gateway_posts_to_the_phone_api(): void
    {
        Http::fake(['api.sms-gate.app/*' => Http::response(['id' => 'abc123', 'state' => 'Pending'], 202)]);

        $id = (new SmsGateGateway('user', 'pass'))->send('+306941234567', 'Γεια');

        $this->assertSame('abc123', $id);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.sms-gate.app/3rdparty/v1/messages'
            && $request['phoneNumbers'] === ['+306941234567']
            && $request['textMessage']['text'] === 'Γεια');
    }

    public function test_budgetsms_gateway_sends_digits_only_number_and_returns_the_sms_id(): void
    {
        Http::fake(['api.budgetsms.net/*' => Http::response('OK 64354593', 200)]);

        $id = (new BudgetSmsGateway('user', '123', 'handle', 'FiltraNerou'))->send('+306941234567', 'Γεια σας');

        $this->assertSame('64354593', $id);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.budgetsms.net/sendsms/')
            && $request['to'] === '306941234567'
            && $request['from'] === 'FiltraNerou'
            && $request['msg'] === 'Γεια σας'
            && $request['userid'] === '123');
    }

    public function test_budgetsms_errors_are_explained_and_recorded_as_failed(): void
    {
        Http::fake(['api.budgetsms.net/*' => Http::response('ERR 1004', 200)]);
        config([
            'services.sms.driver' => 'budgetsms',
            'services.sms.budgetsms' => ['username' => 'u', 'userid' => '1', 'handle' => 'h', 'from' => 'FiltraNerou'],
        ]);
        $this->app->forgetInstance(SmsGateway::class);
        $this->app->offsetUnset(SmsGateway::class);
        $this->app->register(AppServiceProvider::class, force: true);

        $message = app(SmsService::class)->send('6941234567', 'test', 'customer');

        $this->assertSame('failed', $message->status);
        $this->assertSame('budgetsms', $message->provider);
        $this->assertStringContainsString('IP του server', $message->error);
    }

    public function test_budgetsms_connection_errors_do_not_leak_the_credentials(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28 for https://api.budgetsms.net/sendsms/?handle=secret-handle'));

        try {
            (new BudgetSmsGateway('user', '123', 'secret-handle', 'FiltraNerou'))->send('+35799123456', 'test');
            $this->fail('Expected an exception');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString('secret-handle', $e->getMessage());
            $this->assertStringContainsString('BudgetSMS', $e->getMessage());
        }
    }

    public function test_phone_numbers_are_normalized(): void
    {
        $this->assertSame('+306941234567', SmsService::normalizePhone('694 123 4567'));
        $this->assertSame('+306941234567', SmsService::normalizePhone('00306941234567'));
        $this->assertSame('+306941234567', SmsService::normalizePhone('306941234567'));
        $this->assertSame('+35799123456', SmsService::normalizePhone('+357 99 123456'));
    }
}
