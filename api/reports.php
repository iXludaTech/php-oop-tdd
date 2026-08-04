<?php

declare(strict_types=1);

use App\Entity\BugReport;
use App\Helpers\Config;
use App\Helpers\DbQueryBuilderFactory;
use App\Helpers\Env;
use App\Http\Request;
use App\Http\Response;
use App\Http\Validator;
use App\Logger\Logger;
use App\Repository\BugReportRepository;

require __DIR__ . '/../vendor/autoload.php';

Env::load(__DIR__ . '/../.env');

$request = Request::capture();
$config = Config::get('app');

// ---------------------------------------------------------------------------
// Optional bearer-token authentication.
// ---------------------------------------------------------------------------
$token = (string) ($config['api_token'] ?? '');
if ($token !== '') {
    $provided = $request->header('X-Api-Token') ?? $request->query('token', '');
    if (!is_string($provided) || !hash_equals($token, $provided)) {
        Response::json(['message' => 'Unauthorized. Provide a valid API token.'], 401)->send();
        exit;
    }
}

try {
    $queryBuilder = DbQueryBuilderFactory::make('database', (string) env('DB_DRIVER', 'pdo'));
    $reports = new BugReportRepository($queryBuilder);
} catch (Throwable $exception) {
    (new Logger())->critical($exception->getMessage(), ['file' => $exception->getFile(), 'line' => $exception->getLine()]);
    Response::json(['message' => 'The database is currently unavailable.'], 503)->send();
    exit;
}

// ---------------------------------------------------------------------------
// GET /api/reports.php            -> list (with optional filters)
// GET /api/reports.php?id=123     -> single record
// ---------------------------------------------------------------------------
if ($request->isGet()) {
    $id = (int) $request->query('id', 0);

    if ($id > 0) {
        $report = $reports->find($id);
        if ($report === null) {
            Response::json(['message' => 'Report not found.'], 404)->send();
            exit;
        }
        Response::json($report->toArray())->send();
        exit;
    }

    $search = trim((string) $request->query('search', ''));
    $status = in_array((string) $request->query('status', ''), BugReport::STATUSES, true)
        ? (string) $request->query('status')
        : null;
    $priority = in_array((string) $request->query('priority', ''), BugReport::PRIORITIES, true)
        ? (string) $request->query('priority')
        : null;

    $rows = $reports->findFiltered($search, $status, $priority, 'created_at', 'DESC');

    Response::json(array_map(
        static fn (BugReport $report): array => $report->toArray(),
        $rows
    ))->send();
    exit;
}

// ---------------------------------------------------------------------------
// POST /api/reports.php           -> create a report from a JSON body
// ---------------------------------------------------------------------------
if ($request->isPost()) {
    $data = $request->json();

    $validator = new Validator();
    $rules = [
        'report_type' => 'required|in:' . implode(',', BugReport::REPORT_TYPES),
        'email' => 'required|email|max:254',
        'message' => 'required|min:10|max:2000',
        'link' => 'url|max:500',
        'status' => 'required|in:' . implode(',', BugReport::STATUSES),
        'priority' => 'required|in:' . implode(',', BugReport::PRIORITIES),
    ];

    if (!$validator->validate($data, $rules)) {
        Response::json([
            'message' => 'Validation failed.',
            'errors' => $validator->errors(),
        ], 422)->send();
        exit;
    }

    $report = (new BugReport())
        ->setReportType($data['report_type'])
        ->setEmail($data['email'])
        ->setLink($data['link'] ?? null)
        ->setMessage($data['message'])
        ->setStatus($data['status'])
        ->setPriority($data['priority']);

    $created = $reports->create($report);

    (new Logger())->info('Bug report created via API', ['id' => $created->getId(), 'type' => $created->getReportType()]);

    Response::json([
        'message' => 'Report created.',
        'report' => $created->toArray(),
    ], 201)->send();
    exit;
}

Response::json(['message' => 'Method not allowed.'], 405)->send();
