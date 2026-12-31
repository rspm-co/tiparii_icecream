<?php
// Copy to config.php outside ALL web document roots; never commit production credentials.
// Keep booking_enabled false until deployment, security and integration tests pass.
return [
    'booking_enabled' => getenv('TIPARII_BOOKING_ENABLED') === 'true',
    'dsn' => getenv('TIPARII_DB_DSN') ?: '',
    'db_user' => getenv('TIPARII_DB_USER') ?: '',
    'db_password' => getenv('TIPARII_DB_PASSWORD') ?: '',
    'turnstile_site_key' => getenv('TIPARII_TURNSTILE_SITE_KEY') ?: '',
    'turnstile_secret' => getenv('TIPARII_TURNSTILE_SECRET') ?: '',
    'turnstile_hostname' => 'tiparii.com',
    'turnstile_action' => 'appointment_booking',
    // Generate a random secret of at least 32 bytes and store it privately.
    'rate_limit_secret' => getenv('TIPARII_RATE_LIMIT_SECRET') ?: '',
    // Enable only after credentials, image header and approved templates are configured and tested.
    'whatsapp_enabled' => getenv('TIPARII_WHATSAPP_ENABLED') === 'true',
    'whatsapp_base_url' => 'https://speedx.visionhlt.com',
    'whatsapp_access_token' => getenv('TIPARII_WHATSAPP_TOKEN') ?: '',
    'whatsapp_api_version' => getenv('TIPARII_WHATSAPP_API_VERSION') ?: '',
    'whatsapp_phone_number_id' => getenv('TIPARII_WHATSAPP_PHONE_NUMBER_ID') ?: '',
    'whatsapp_image_url' => getenv('TIPARII_WHATSAPP_IMAGE_URL') ?: '',
    'office_address' => 'Office No. 101 & 102, Lake Breeze Society, Gujarwadi Phata, Katraj, Pune 411046',
    'whatsapp_confirmation_template' => 'tiparii_appointment_confirmation_en',
    'whatsapp_reminder_24h_template' => getenv('TIPARII_WHATSAPP_REMINDER_24H_TEMPLATE') ?: '',
    'whatsapp_reminder_2h_template' => getenv('TIPARII_WHATSAPP_REMINDER_2H_TEMPLATE') ?: '',
    // Keep false until both approved reminder templates are confirmed to use the same image header and five body parameters.
    'whatsapp_reminders_same_format' => getenv('TIPARII_WHATSAPP_REMINDERS_SAME_FORMAT') === 'true',
    'whatsapp_transport_file' => getenv('TIPARII_WHATSAPP_TRANSPORT_FILE') ?: dirname(__DIR__) . '/app/tiparii-speedx.php',
];
