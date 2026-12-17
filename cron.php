<?php

/*
| Entry point for hosting cron managers that can only run a PHP file without
| arguments (e.g. IONOS Web Hosting). Schedule it once a day; it sends the
| reminders that are due. Lives outside public/, so it can't be opened from the web.
*/

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArrayInput;

define('LARAVEL_START', microtime(true));

require __DIR__.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

exit($app->handleCommand(new ArrayInput(['command' => 'filters:send-reminders'])));
