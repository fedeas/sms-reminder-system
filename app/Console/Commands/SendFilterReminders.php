<?php

namespace App\Console\Commands;

use App\Services\FilterReminderService;
use App\Support\AutoMigrate;
use App\Support\CronStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendFilterReminders extends Command
{
    protected $signature = 'filters:send-reminders {--source=cron : Who started the run (cron, web)}';

    protected $description = 'Send the filter-change SMS reminders that are due (customer + admin)';

    public function handle(FilterReminderService $reminders): int
    {
        // The daily cron may be the first thing to run after an update uploaded without SSH.
        AutoMigrate::ifNeeded();

        // If both a UnixCron and a WebCron are set up, they must not send the same SMS twice.
        $lock = Cache::lock('filters:send-reminders', 600);

        if (! $lock->get()) {
            $this->warn('Already running');

            return self::SUCCESS;
        }

        try {
            $result = $reminders->remindAllDue();
            CronStatus::recordRun($this->option('source'), $result);
        } finally {
            $lock->release();
        }

        $this->info("OK. Sent: {$result['sent']}, failed: {$result['failed']}");

        return self::SUCCESS;
    }
}
