<?php

use App\Support\CronStatus;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// For hosting "WebCron" (calls a URL once a day). The secret token is shown on the Settings page.
Route::get('/cron/{token}', function (string $token) {
    abort_unless(hash_equals(CronStatus::token(), $token), 404);

    set_time_limit(300);
    Artisan::call('filters:send-reminders', ['--source' => 'web']);

    return response(trim(Artisan::output()), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->middleware('throttle:10,1')->name('cron');
