<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Runs pending migrations once after a code update, for hosting without SSH (IONOS Web Hosting).
 *
 * A marker file remembers which set of migration files the database was last migrated with,
 * so on normal requests this costs one directory listing and one small file read.
 */
class AutoMigrate
{
    public static function ifNeeded(): void
    {
        // Tests migrate their own database (RefreshDatabase) and must not touch the real marker.
        if (app()->runningUnitTests()) {
            return;
        }

        $version = md5(implode('|', array_map('basename', glob(database_path('migrations/*.php')) ?: [])));
        $marker = storage_path('app/private/schema-version');

        if (@file_get_contents($marker) === $version) {
            return;
        }

        $lock = @fopen($marker.'.lock', 'c');

        if (! $lock || ! flock($lock, LOCK_EX)) {
            return;
        }

        try {
            // Another request may have migrated while we waited for the lock.
            if (@file_get_contents($marker) !== $version) {
                Artisan::call('migrate', ['--force' => true]);
                file_put_contents($marker, $version);
            }
        } catch (Throwable $e) {
            report($e); // no marker written, so the next request tries again
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
