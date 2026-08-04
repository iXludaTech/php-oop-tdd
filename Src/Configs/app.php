<?php

declare(strict_types=1);

return [
    'app_name' => env('APP_NAME', 'Bug Tracker'),
    'owner' => env('APP_OWNER', 'iXludaTech'),
    'owner_url' => env('APP_OWNER_URL', 'https://github.com/iXludaTech'),
    'env' => env('APP_ENV', 'local'),
    'debug' => env('APP_DEBUG', true),
    'timezone' => env('APP_TIMEZONE', 'UTC'),
    'version' => env('APP_VERSION', '3.0.0'),
    'per_page' => (int) env('APP_PER_PAGE', 10),
    'log_path' => env('APP_LOG_PATH', __DIR__ . '/../Logger'),
    'api_token' => env('APP_API_TOKEN', ''),
    'submit_limit' => (int) env('APP_SUBMIT_LIMIT', 10),
    'submit_window' => (int) env('APP_SUBMIT_WINDOW', 60),
    'recent_activities' => (int) env('APP_RECENT_ACTIVITIES', 8),
];
