# Automated SMS Reminder System

An admin panel that schedules and sends **automatic SMS reminders** to customers of a
water-filter service business: each customer gets a text one week before their filters are due
for replacement, and the admin is notified at the same moment. Built for a real small business
and running in production on low-cost shared hosting.

**Stack:** Laravel 13 · Filament 5 · Livewire 4 · SQLite · PHPUnit

## Features

- **Automatic scheduling:** next change = last change + 8 months (or a per-customer interval,
  or a one-off specific date); the SMS goes out 7 days before. Each reminder is sent once per cycle
  and failed sends are retried on the next run.
- **Admin notified together with the customer:** SMS copy to the admin phones plus an
  in-panel notification.
- **Editable message templates** from the panel, with placeholders (`{name}`, `{date}`,
  `{company}`…), a **live preview** and an SMS part/cost counter (GSM 160 vs Unicode 70).
- **Per-customer language** (Greek / English) or a **fully custom message** per customer.
- **Pluggable SMS gateways** behind one interface: BudgetSMS, SMS.to, Twilio, SMSGate (Android
  phone as a free gateway), and a log driver for development.
- **SMS history** with delivery status and provider errors translated into plain language.
- **Multiple admin users**, responsive UI tuned for phones, tablets and large screens.

## Engineering notes

- **Runs on shared hosting with no SSH:** pending migrations apply themselves on the first
  request after an update (`AutoMigrate`, guarded by a file lock); settings changed in the panel
  are stored as JSON outside the web root instead of requiring `.env` edits.
- **Two ways to trigger the daily run:** a `cron.php` entry point for hosting cron managers, or
  a secret **WebCron URL** shown in the panel together with the last run time. A cache lock
  makes concurrent runs safe, so the same SMS is never sent twice.
- **Deploy scripts** (PowerShell) build a full first-install package, or an update package that
  contains only the files changed since the last deploy.
- Phone numbers are normalized to E.164 with a configurable default country code.
- Feature tests cover scheduling, retries, templates, gateways, the WebCron endpoint and the
  panel forms (`php artisan test`).

## Quick start

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed      # sample customers, SMS_DRIVER=log (nothing is really sent)
php artisan make:filament-user
php artisan serve               # http://localhost:8000/admin
```

---

# Οδηγός (Ελληνικά)

Admin panel (Laravel 13 + Filament 5) για καταχώρηση πελατών με φίλτρα νερού.
Κάθε **8 μήνες μείον 1 εβδομάδα** από την τελευταία αλλαγή στέλνεται αυτόματα SMS στον πελάτη
και **ταυτόχρονα** ειδοποιείται ο admin (SMS στο κινητό του + ειδοποίηση στο καμπανάκι του panel).

## Εκκίνηση (τοπικά)

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan make:filament-user      # δημιουργία λογαριασμού admin
php artisan serve                   # http://localhost:8000/admin
```

Δοκιμαστικά δεδομένα: `php artisan db:seed` (χρησιμοποιεί τα `SEED_ADMIN_*` του `.env`).

## Πώς δουλεύει

- Στον πελάτη καταχωρείς την **ημερομηνία τελευταίας αλλαγής/εγκατάστασης**. Η εφαρμογή υπολογίζει
  την επόμενη αλλαγή (+8 μήνες) και την ημερομηνία του SMS (−7 ημέρες).
- Κάθε μέρα στις `FILTER_REMINDER_TIME` τρέχει το `php artisan filters:send-reminders`, που στέλνει
  όσα SMS έχουν έρθει η ώρα τους (μία φορά ανά κύκλο).
- Σε κάθε πελάτη μπορείς να βάλεις άλλους μήνες (π.χ. 6) ή μια **συγκεκριμένη ημερομηνία** επόμενης αλλαγής.
  Η ημερομηνία ισχύει μόνο για αυτή την αλλαγή. Το SMS φεύγει πάντα 1 εβδομάδα πριν.
- Όταν αλλάξεις τα φίλτρα, πάτα **«Αλλάχτηκαν φίλτρα»**. Ξεκινά νέος κύκλος (8 μήνες ή οι μήνες του πελάτη).
- Αν αποτύχει η αποστολή, ο admin ειδοποιείται στο panel και γίνεται νέα προσπάθεια την επόμενη μέρα.
- Όλα τα SMS καταγράφονται στο **Ιστορικό SMS**.

## Scheduler (απαραίτητο στον server)

Linux cron:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Windows: Task Scheduler που τρέχει κάθε λεπτό `php artisan schedule:run`, ή για δοκιμές `php artisan schedule:work`.

Σε hosting που τρέχει μόνο αρχείο PHP χωρίς παραμέτρους (π.χ. IONOS Web Hosting), βάλε cron **μία φορά τη μέρα**
στο `cron.php`. Αυτό τρέχει απευθείας το `filters:send-reminders`.

## Ανέβασμα στο IONOS Web Hosting (χωρίς SSH)

**1. Φτιάξε το πακέτο** στον υπολογιστή σου (θα σου ζητήσει email/κωδικό για τον admin):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\build-ionos.ps1 -AppUrl https://filtra.to-domain-sou.co.uk
```

Βγάζει το `build\water-filter-reminders.zip` (~23 MB) με όλα μέσα: dependencies, `.env` production, βάση SQLite και τον admin.

**2. PHP:** στο IONOS → Hosting → **PHP settings** διάλεξε **PHP 8.4** (ή 8.3).

**3. Ανέβασμα:** Webspace Explorer → ανέβασε το zip στη **ρίζα** του webspace (όχι μέσα στον φάκελο του άλλου
project) → Extract. Θα δημιουργηθεί ο φάκελος `/water-filter-reminders`. Εναλλακτικά: SFTP με FileZilla
(τα στοιχεία είναι στο Hosting → SFTP & SSH).

**4. Subdomain:** Domains & SSL → το domain σου → **Create subdomain** (π.χ. `filtra`) → Use with: **Webspace** →
φάκελος **`/water-filter-reminders/public`** (σημαντικό: το `public`). Ενεργοποίησε και το δωρεάν SSL.

**5. Cron:** Hosting → **Cron Jobs** → νέο → **WebCron** → URL: η «Διεύθυνση για WebCron» από τις **Ρυθμίσεις**
του panel → Interval **Extended** `0 9 * * *` (09:00 Γερμανίας = 10:00 Κύπρου). Στις Ρυθμίσεις φαίνεται και η
«Τελευταία εκτέλεση». Εναλλακτικά **UnixCron**: `/usr/bin/php8.4-cli -f ~/water-filter-reminders/cron.php`.
Αν τρέξουν και τα δύο, δεν στέλνεται τίποτα διπλό.

**6. SMS:** άνοιξε το `water-filter-reminders/.env` στο Webspace Explorer και συμπλήρωσε `SMS_DRIVER`,
`SMSGATE_USERNAME`/`SMSGATE_PASSWORD` (ή άλλο πάροχο) και `ADMIN_SMS_PHONES`.

**7. Έλεγχος ασφάλειας:** άνοιξε `https://to-kirio-domain-sou/water-filter-reminders/.env`. Πρέπει να βγάζει
**403 Forbidden**, όχι το περιεχόμενο. Το `.htaccess` στη ρίζα της εφαρμογής το εξασφαλίζει.

### Ενημέρωση εφαρμογής που τρέχει ήδη

Μην ξανανεβάζεις το πλήρες zip: περιέχει άδεια βάση και θα σβήσει πελάτες, ιστορικό και ρυθμίσεις. Φτιάξε πακέτο μόνο με κώδικα:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\build-update.ps1
```

Το `update.zip` έχει **μόνο τα αρχεία που άλλαξαν** από το προηγούμενο update.zip (η λίστα γράφεται στο
`build\update-manifest.json`), οπότε το IONOS ζητά αντικατάσταση μόνο για αυτά. Ανέβαζε κάθε update.zip πριν φτιάξεις
το επόμενο. Αν δεν είσαι σίγουρος τι έχει ο server, πρόσθεσε `-All` για όλα τα αρχεία κώδικα.

Ανέβασε το `build\update.zip` στη ρίζα του webspace και κάνε **Extract** πάνω στον υπάρχοντα φάκελο (αντικατάσταση αρχείων).
Το `.env`, η βάση, το `storage` και το `vendor` μένουν όπως είναι.
Αν η ενημέρωση φέρνει αλλαγές στη βάση, εφαρμόζονται αυτόματα στο πρώτο άνοιγμα μιας σελίδας (ή στο επόμενο cron).

Αν δεις σφάλμα «could not find driver», το IONOS δεν έχει SQLite για PHP, οπότε χρειάζεται αλλαγή σε MariaDB
(περιλαμβάνεται στο πακέτο hosting).

## Ρυθμίσεις (.env)

| Μεταβλητή | Περιγραφή |
|---|---|
| `FILTER_INTERVAL_MONTHS` | Κάθε πόσους μήνες αλλάζουν τα φίλτρα (8) |
| `FILTER_REMINDER_DAYS_BEFORE` | Πόσες μέρες πριν στέλνεται το SMS (7) |
| `FILTER_REMINDER_TIME` | Ώρα αποστολής (10:00) |
| `SMS_DEFAULT_COUNTRY_CODE` | Κωδικός χώρας για νούμερα χωρίς πρόθεμα (357 Κύπρος, 30 Ελλάδα) |
| `ADMIN_SMS_PHONES` | Κινητά admin (με κόμμα) που παίρνουν αντίγραφο |
| `SMS_DRIVER` | `log` (δοκιμές), `budgetsms`, `smsgate`, `smsto` ή `twilio` |
| `BUDGETSMS_USERNAME` / `BUDGETSMS_USERID` / `BUDGETSMS_HANDLE` | Στοιχεία API του BudgetSMS |
| `BUDGETSMS_FROM` | Όνομα αποστολέα στο κινητό (έως 11 λατινικά γράμματα/ψηφία, χωρίς κενά) |
| `SMS_CUSTOMER_TEMPLATE` / `SMS_CUSTOMER_TEMPLATE_EN` / `SMS_ADMIN_TEMPLATE` | Κείμενα SMS. Placeholders: `{name}` `{phone}` `{address}` `{filter_model}` `{date}` `{months}` `{company}` |

Τα κείμενα των SMS (ελληνικά και αγγλικά), ο αποστολέας, τα κινητά του admin και ο κωδικός χώρας αλλάζουν και από το panel (**Ρυθμίσεις**).
Σε κάθε πελάτη διαλέγεις γλώσσα (Ελληνικά / English) ή γράφεις δικό του μήνυμα. Μετά την ημερομηνία αλλαγής δεν στέλνεται υπενθύμιση.
Ό,τι αποθηκευτεί εκεί υπερισχύει του `.env` και γράφεται στο `storage/app/private/settings.json`.

Με `SMS_DRIVER=log` τα μηνύματα δεν στέλνονται, γράφονται στο `storage/logs/laravel.log`.

## Η φθηνότερη αποστολή SMS: Android κινητό (SMSGate)

Η δωρεάν, open-source εφαρμογή [SMSGate](https://sms-gate.app/) στέλνει τα SMS από την κάρτα SIM ενός Android κινητού.
Αν το πακέτο της SIM έχει απεριόριστα SMS, το κόστος ανά μήνυμα είναι μηδενικό.

1. Εγκατέστησε το SMSGate σε ένα Android κινητό (Android 5+) με κάρτα SIM και δώσε άδεια για SMS.
2. Ενεργοποίησε το **Cloud server** στην εφαρμογή και κράτα το username και το password που εμφανίζει.
3. Στο `.env` βάλε `SMS_DRIVER=smsgate`, `SMSGATE_USERNAME=...` και `SMSGATE_PASSWORD=...`.
4. Το κινητό πρέπει να μένει αναμμένο, στον φορτιστή, με internet, και χωρίς «εξοικονόμηση μπαταρίας» για το SMSGate.

Σημείωση: το SMSGate απαντά «παραλήφθηκε» αμέσως και το κινητό στέλνει λίγο μετά. Αν το κινητό είναι
κλειστό ή η SIM δεν έχει υπόλοιπο, η αποτυχία δεν φαίνεται στο Ιστορικό SMS, μόνο στην εφαρμογή στο κινητό.


## Tests

```bash
php artisan test
```
