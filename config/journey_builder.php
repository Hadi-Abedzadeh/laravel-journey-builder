<?php

return [
    // Public S3 prefix for CSS, JS and fonts; does not require a host .env change.
    'asset_base_url' => 'https://s3.ir-thr-at1.arvanstorage.ir/farabi-amoozin/marketingplus/public/vendor/journey-builder',
    'connection' => env('JOURNEY_BUILDER_DB_CONNECTION', env('DB_CONNECTION', 'sqlsrv')),
    'source_table' => env('JOURNEY_BUILDER_SOURCE_TABLE', 'member_data'),
    'route_prefix' => env('JOURNEY_BUILDER_ROUTE_PREFIX', 'journeys'),
    // gate/auth use the host application; basic uses HTTP Basic credentials; local is loopback-only in APP_ENV=local.
    'dashboard_access' => env('JOURNEY_BUILDER_DASHBOARD_ACCESS', 'gate'),
    'dashboard_gate' => env('JOURNEY_BUILDER_DASHBOARD_GATE', 'manage-journeys'),
    'basic_username' => env('JOURNEY_BUILDER_BASIC_USERNAME', ''),
    'basic_password' => env('JOURNEY_BUILDER_BASIC_PASSWORD', ''),
    'auto_schedule' => env('JOURNEY_BUILDER_AUTO_SCHEDULE', false),
    // Enable only AFTER applying v3.1 migration and configuring a permanent hash key.
    'retention' => [
        'purge_on_exit' => (bool) env('JOURNEY_BUILDER_PURGE_ON_EXIT', false),
        'enrollment_hash_key' => env('JOURNEY_BUILDER_ENROLLMENT_HASH_KEY', ''),
    ],
    'monitoring' => [
        // Heartbeat rows can grow quickly (three commands per minute).
        'command_log_days' => (int) env('JOURNEY_BUILDER_COMMAND_LOG_DAYS', 14),
    ],
    'max_delivery_attempts' => (int) env('JOURNEY_BUILDER_MAX_DELIVERY_ATTEMPTS', 3),
    // A source upsert alone cannot reconstruct an event that was overwritten.
    // Enable only after wiring EventRecorder::record() into the producer.
    'event_history' => [
        'enabled' => (bool) env('JOURNEY_BUILDER_EVENT_HISTORY_ENABLED', false),
        'retention_days' => max(91, (int) env('JOURNEY_BUILDER_EVENT_RETENTION_DAYS', 120)),
    ],
    'timezone' => env('JOURNEY_BUILDER_TIMEZONE', 'Asia/Tehran'),
    'member_timezone' => env('JOURNEY_BUILDER_MEMBER_TIMEZONE', config('app.timezone', 'UTC')),
    'sms' => [
        // Explicit operator enable; a new installation MUST NOT silently send live SMS.
        'managed_enabled' => (bool) env('JOURNEY_BUILDER_MANAGED_SMS_ENABLED', false),
        // The documented Kavenegar per-request limit is 200.
        'chunk_size' => (int) env('JOURNEY_BUILDER_SMS_CHUNK_SIZE', 200),
        'url' => env('JOURNEY_BUILDER_SMS_URL', env('JOURNEY_SMS_URL')),
        'token' => env('JOURNEY_BUILDER_SMS_TOKEN', env('JOURNEY_SMS_TOKEN')),
        'enabled' => env('JOURNEY_BUILDER_SMS_ENABLED', false),
        'include_phone' => env('JOURNEY_BUILDER_SMS_INCLUDE_PHONE', false),
        'timeout' => 15,
        // Poll provider delivery receipts after accepted send; separate from the original SMS send status.
        'receipt_poll_enabled' => (bool) env('JOURNEY_BUILDER_SMS_RECEIPTS_ENABLED', false),
        'receipt_batch' => (int) env('JOURNEY_BUILDER_SMS_RECEIPT_BATCH', 500),
    ],
    'channels' => [
        // Must be explicitly enabled after configuring and testing accounts.
        'email' => ['enabled'=>(bool)env('JOURNEY_BUILDER_EMAIL_ENABLED',false)],
        'webpush' => ['enabled'=>(bool)env('JOURNEY_BUILDER_WEBPUSH_ENABLED',false)],
    ],
    // MongoDB connection only. Collection names and onsite schema live in OnsiteMongoService.
    // Do not put Mongo credentials into Git or Packagist releases.
    'onsite' => [
        'mongo' => [
            'uri' => env('JOURNEY_BUILDER_MONGODB_URI', ''),
        ],
    ],
    'api' => [
        'enabled' => env('JOURNEY_BUILDER_API_ENABLED', false),
        'timeout' => 15,
    ],
];
