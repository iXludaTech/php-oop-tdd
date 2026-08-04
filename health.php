<?php

declare(strict_types=1);

use App\Helpers\App;
use App\Helpers\DbQueryBuilderFactory;
use App\Helpers\Env;
use App\Http\Response;
use App\Logger\Logger;

require __DIR__ . '/vendor/autoload.php';

Env::load(__DIR__ . '/.env');

$app = new App();

$payload = [
    'status' => 'ok',
    'app' => $app->getVersion(),
    'environment' => $app->getEnvironment(),
    'time' => $app->getServerTime()->format(DATE_ATOM),
    'database' => 'ok',
];

try {
    $queryBuilder = DbQueryBuilderFactory::make('database', (string) env('DB_DRIVER', 'pdo'));
    $queryBuilder->raw('SELECT 1')->get();
} catch (Throwable $exception) {
    (new Logger())->critical('Health check failed: ' . $exception->getMessage());
    $payload['status'] = 'degraded';
    $payload['database'] = 'error';
}

Response::json($payload, $payload['status'] === 'ok' ? 200 : 503)->send();
