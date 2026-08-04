<?php

declare(strict_types=1);

return [
    'pdo' => [
        'driver' => env('DB_DRIVER', 'mysql'),
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', 3306),
        'db_name' => env('DB_NAME', 'bug_app'),
        'db_username' => env('DB_USERNAME', 'root'),
        'db_user_password' => env('DB_PASSWORD', ''),
        'default_fetch' => PDO::FETCH_OBJ,
    ],
    'mysqli' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', 3306),
        'db_name' => env('DB_NAME', 'bug_app'),
        'db_username' => env('DB_USERNAME', 'root'),
        'db_user_password' => env('DB_PASSWORD', ''),
        'default_fetch' => MYSQLI_ASSOC,
    ],
];
