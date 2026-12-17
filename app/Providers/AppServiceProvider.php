<?php

namespace App\Providers;

use App\Services\Sms\BudgetSmsGateway;
use App\Services\Sms\LogGateway;
use App\Services\Sms\SmsGateGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsToGateway;
use App\Services\Sms\TwilioGateway;
use App\Support\AppSettings;
use App\Support\AutoMigrate;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, function () {
            $config = config('services.sms');

            return match ($config['driver']) {
                'log' => new LogGateway,
                'budgetsms' => new BudgetSmsGateway(
                    (string) $config['budgetsms']['username'],
                    (string) $config['budgetsms']['userid'],
                    (string) $config['budgetsms']['handle'],
                    (string) $config['budgetsms']['from'],
                ),
                'smsgate' => new SmsGateGateway(
                    (string) $config['smsgate']['username'],
                    (string) $config['smsgate']['password'],
                    (string) $config['smsgate']['url'],
                ),
                'twilio' => new TwilioGateway(
                    (string) $config['twilio']['sid'],
                    (string) $config['twilio']['token'],
                    (string) $config['twilio']['from'],
                ),
                'smsto' => new SmsToGateway(
                    (string) $config['smsto']['api_key'],
                    $config['smsto']['sender_id'],
                ),
                default => throw new InvalidArgumentException("Unknown SMS driver [{$config['driver']}]"),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // SMS texts / phones saved from the panel's Settings page override config('filters.*').
        AppSettings::apply();

        // No SSH on the hosting: apply new migrations on the first web request after an update.
        // (Console commands run their own `migrate`; the reminder command calls this itself.)
        if (! $this->app->runningInConsole()) {
            AutoMigrate::ifNeeded();
        }

        // Browser-native date inputs follow the OS locale (e.g. mm/dd/yyyy on an English Mac);
        // Filament's own picker shows dd/mm/yyyy everywhere, Safari included.
        DatePicker::configureUsing(fn (DatePicker $picker) => $picker
            ->native(false)
            ->displayFormat('d/m/Y')
            ->firstDayOfWeek(1));
    }
}
