<?php

return [

    /*
    | Every how many months the filters must be changed, and how many days
    | before that date the reminder SMS is sent.
    */
    'interval_months' => (int) env('FILTER_INTERVAL_MONTHS', 8),

    'reminder_days_before' => (int) env('FILTER_REMINDER_DAYS_BEFORE', 7),

    // Time of day (24h) the daily reminder run happens.
    'reminder_time' => env('FILTER_REMINDER_TIME', '10:00'),

    // Prefix added to phone numbers entered without a country code (357 = Cyprus, 30 = Greece).
    'default_country_code' => env('SMS_DEFAULT_COUNTRY_CODE', '357'),

    // Comma-separated phone numbers of the admin(s) who get a copy of every reminder.
    'admin_phones' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_SMS_PHONES', ''))))),

    /*
    | SMS templates. Placeholders: {name}, {phone}, {address}, {filter_model},
    | {date} (filter change date), {months}, {company}.
    |
    | Greek SMS are billed per 70 characters, English per 160, so keep them short.
    | Each customer gets the text in their language, unless they have their own custom SMS.
    */
    'customer_template' => env(
        'SMS_CUSTOMER_TEMPLATE',
        '{company}: {name}, τα φίλτρα νερού σας πρέπει να αλλαχτούν έως {date}. Καλέστε μας για ραντεβού.'
    ),

    'customer_template_en' => env(
        'SMS_CUSTOMER_TEMPLATE_EN',
        '{company}: Dear {name}, your water filters are due for replacement on {date}. Please call us to book an appointment.'
    ),

    'admin_template' => env(
        'SMS_ADMIN_TEMPLATE',
        'Υπενθύμιση φίλτρων: {name} ({phone}), αλλαγή στις {date}. Διεύθυνση: {address}. Φίλτρο: {filter_model}'
    ),

    // Business name used for {company} in the SMS texts.
    'company_name' => env('SMS_COMPANY_NAME', env('APP_NAME', 'Φίλτρα Νερού')),

    // File (on the private "local" disk) holding the values above as changed from the panel's Settings page.
    'settings_file' => env('FILTER_SETTINGS_FILE', 'settings.json'),

    // WebCron secret + last run time (storage/app/private).
    'cron_file' => env('FILTER_CRON_FILE', 'cron.json'),

];
