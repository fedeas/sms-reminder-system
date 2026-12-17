<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Settings the admin can change from the panel (SMS texts, sender, phones, country code).
 *
 * Stored as JSON in storage/app/private (not reachable from the web) instead of the database,
 * so deploying this feature to shared hosting needs no migration. Saved values are laid over
 * the config paths below, so the rest of the app just reads config as before.
 */
class AppSettings
{
    /** Setting key => config path it overrides. */
    public const PATHS = [
        'customer_template' => 'filters.customer_template',
        'customer_template_en' => 'filters.customer_template_en',
        'admin_template' => 'filters.admin_template',
        'admin_phones' => 'filters.admin_phones',
        'default_country_code' => 'filters.default_country_code',
        'company_name' => 'filters.company_name',
        'sms_sender' => 'services.sms.budgetsms.from',
    ];

    /** Values from config files + .env, before anything saved in the panel. */
    private static ?array $defaults = null;

    public static function apply(): void
    {
        self::$defaults ??= self::current();

        foreach (self::stored() as $key => $value) {
            config([self::PATHS[$key] => $value]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        return array_map(fn (string $path) => config($path), self::PATHS);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return self::$defaults ?? self::current();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        $values = Arr::only($values, array_keys(self::PATHS));

        Storage::disk('local')->put(self::file(), json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        self::apply();
    }

    public static function reset(): void
    {
        Storage::disk('local')->delete(self::file());

        foreach (self::defaults() as $key => $value) {
            config([self::PATHS[$key] => $value]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function stored(): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::file())) {
            return [];
        }

        return Arr::only(json_decode($disk->get(self::file()), true) ?: [], array_keys(self::PATHS));
    }

    private static function file(): string
    {
        return config('filters.settings_file');
    }
}
