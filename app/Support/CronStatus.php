<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The secret token of the WebCron address and when the reminders last ran.
 *
 * Kept as JSON in storage/app/private (not reachable from the web), so it works on
 * hosting where .env can't be edited, and survives "reset to defaults" in Settings.
 */
class CronStatus
{
    /** Secret part of /cron/{token}; created the first time it is needed. */
    public static function token(): string
    {
        $data = self::read();

        if (blank($data['token'] ?? null)) {
            $data['token'] = Str::random(40);
            self::write($data);
        }

        return $data['token'];
    }

    public static function url(): string
    {
        return url('/cron/'.self::token());
    }

    /**
     * @param  array{sent: int, failed: int}  $result
     */
    public static function recordRun(string $source, array $result): void
    {
        $data = self::read();
        $data['last_run'] = ['at' => now()->toIso8601String(), 'source' => $source] + $result;

        self::write($data);
    }

    /**
     * @return array{at: Carbon, source: string, sent: int, failed: int}|null
     */
    public static function lastRun(): ?array
    {
        $run = self::read()['last_run'] ?? null;

        return $run ? ['at' => Carbon::parse($run['at'])] + $run : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function read(): array
    {
        $disk = Storage::disk('local');

        return $disk->exists(self::file()) ? (json_decode($disk->get(self::file()), true) ?: []) : [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function write(array $data): void
    {
        Storage::disk('local')->put(self::file(), json_encode($data, JSON_PRETTY_PRINT));
    }

    private static function file(): string
    {
        return config('filters.cron_file');
    }
}
