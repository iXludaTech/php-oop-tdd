<?php

declare(strict_types=1);

use App\Exception\DatabaseConnectionException;
use App\Helpers\Config;
use App\Helpers\DbQueryBuilderFactory;
use App\Helpers\Env;
use App\Http\Controllers\BugReportController;
use App\Http\Flash;
use App\Http\RateLimiter;
use App\Http\Request;
use App\Http\Session;
use App\Logger\Logger;
use App\Repository\ActivityRepository;
use App\Repository\BugReportRepository;
use App\Security\Honeypot;

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/Src/Exception/exception.php';

Env::load(__DIR__ . '/.env');

$session = new Session();
$flash = new Flash($session);
$request = Request::capture();
$logger = new Logger();
$config = Config::get('app');

$appName = $config['app_name'] ?? 'Bug Tracker';
$appVersion = $config['version'] ?? '3.0.0';

try {
    $queryBuilder = DbQueryBuilderFactory::make('database', (string) env('DB_DRIVER', 'pdo'));
    $reports = new BugReportRepository($queryBuilder);
    $activities = new ActivityRepository($queryBuilder);
} catch (DatabaseConnectionException | Throwable $exception) {
    $logger->critical($exception->getMessage(), ['file' => $exception->getFile(), 'line' => $exception->getLine()]);
    http_response_code(500);
    require __DIR__ . '/Resources/views/error.php';
    exit;
}

$controller = new BugReportController($reports, $activities, $request, $session, $flash, $logger, $config);

// ---------------------------------------------------------------------------
// POST: Create / Update / Delete / Bulk with CSRF, honeypot, throttling and
// the PRG (Post/Redirect/Get) pattern.
// ---------------------------------------------------------------------------
if ($request->isPost()) {
    if (!$session->verifyToken($request->post('csrf_token'))) {
        $flash->error('Your session has expired or the security token is invalid. Please try again.');
    } elseif (!(new Honeypot())->passes($request)) {
        $flash->info('Your report was received.');
    } elseif (!(new RateLimiter(
        $session,
        (int) ($config['submit_limit'] ?? 10),
        (int) ($config['submit_window'] ?? 60)
    ))->allow('submit')) {
        $flash->warning('Too many submissions. Please wait a moment and try again.');
    } elseif ($request->post('add')) {
        $controller->store();
    } elseif ($request->post('update')) {
        $controller->update();
    } elseif ($request->post('delete')) {
        $controller->destroy();
    } elseif ($request->post('bulk')) {
        $controller->bulk();
    }

    header('Location: ' . $request->uri());
    exit;
}

// ---------------------------------------------------------------------------
// GET: list, filter, sort, paginate and export.
// ---------------------------------------------------------------------------
$controller->index();
