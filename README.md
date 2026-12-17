# Automated SMS Reminder System

![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Filament 5](https://img.shields.io/badge/Filament-5-FDAE4B)
![Livewire 4](https://img.shields.io/badge/Livewire-4-4E56A6)
![Tests: PHPUnit](https://img.shields.io/badge/tests-PHPUnit-366488)

An admin panel that schedules and sends **automatic SMS reminders** to the customers of a
water-filter service business. Each customer gets a text one week before their filters are due
for replacement, and the admin is notified at the same moment.

Built for a real small business and **running in production** on low-cost shared hosting.

![Customer list with next filter change and reminder status](docs/screenshots/customers.png)

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/settings.png" alt="Editable SMS templates with live preview and SMS counter"></td>
    <td width="50%"><img src="docs/screenshots/sms-history.png" alt="SMS history with delivery status"></td>
  </tr>
  <tr>
    <td align="center"><sub>Editable templates with live preview and SMS part counter</sub></td>
    <td align="center"><sub>SMS history with delivery status</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/screenshots/customers-dark.png" alt="Dark mode"></td>
    <td width="50%" align="center"><img src="docs/screenshots/mobile.png" alt="Mobile view" height="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Dark mode</sub></td>
    <td align="center"><sub>Responsive layout on a phone</sub></td>
  </tr>
</table>

<sub>Screenshots use sample data from the database seeder. The UI is in Greek, the language of the business it was built for.</sub>

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.4, Laravel 13 |
| Admin UI | Filament 5, Livewire 4, Tailwind CSS |
| Database | SQLite (MariaDB/MySQL supported) |
| SMS gateways | BudgetSMS, SMS.to, Twilio, SMSGate (Android), log driver |
| Testing | PHPUnit feature tests |

## Features

- **Automatic scheduling:** next change = last change + 8 months (or a per-customer interval, or a
  one-off specific date). The SMS goes out 7 days before. Each reminder is sent once per cycle, and
  failed sends are retried on the next run.
- **Admin notified together with the customer:** an SMS copy to the admin phones plus an in-panel
  notification.
- **Editable message templates** in the panel, with placeholders (`{name}`, `{date}`, `{company}`…),
  a **live preview** and an SMS part/cost counter (GSM 160 vs Unicode 70).
- **Per-customer language** (Greek / English) or a **fully custom message** per customer.
- **Pluggable SMS gateways** behind one interface, so switching provider is a config change.
- **SMS history** with delivery status, and provider errors translated into plain language.
- **Multiple admin users**, responsive UI for phones, tablets and large screens, light and dark mode.

## Engineering notes

- **Gateway abstraction:** every provider implements the same interface. A `log` driver lets the whole
  flow run locally without sending real messages.
- **Safe to run more than once:** a cache lock makes concurrent runs safe, so the same SMS is never
  sent twice, even if the hosting cron and the WebCron URL both fire.
- **Runs on shared hosting with no SSH:** pending migrations apply themselves on the first request
  after an update (`AutoMigrate`, guarded by a file lock). Settings changed in the panel are stored
  as JSON outside the web root instead of requiring `.env` edits.
- **Two ways to trigger the daily run:** a `cron.php` entry point for hosting cron managers, or a
  secret **WebCron URL** shown in the panel together with the last run time.
- **Incremental deploys:** PowerShell scripts build a full first-install package, or an update package
  that contains only the files changed since the last deploy.
- **Phone numbers** are normalized to E.164 with a configurable default country code.

## Requirements

- PHP 8.4+ with `pdo_sqlite`, `intl`, `mbstring`
- Composer

## Getting started

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed      # sample customers; SMS_DRIVER=log, so nothing is really sent
php artisan make:filament-user  # create your admin account
php artisan serve               # http://localhost:8000/admin
```

Reminders are sent by a scheduled command. Locally you can run the scheduler with:

```bash
php artisan schedule:work
```

or trigger a run directly with `php artisan filters:send-reminders`. With `SMS_DRIVER=log`,
messages are written to `storage/logs/laravel.log` instead of being sent.

## Tests

Feature tests cover scheduling, retries, templates, gateways, the WebCron endpoint and the panel forms.

```bash
php artisan test
```

## Deployment and configuration

The full setup guide (production cron, shared-hosting deployment without SSH, all `.env` settings
and the free Android SMS gateway) is in Greek, for the business owner:
**[docs/README.el.md](docs/README.el.md)**.
