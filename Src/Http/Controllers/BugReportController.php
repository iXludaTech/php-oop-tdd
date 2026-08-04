<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Entity\Activity;
use App\Entity\BugReport;
use App\Http\Flash;
use App\Http\Paginator;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Http\Validator;
use App\Logger\Logger;
use App\Repository\ActivityRepository;
use App\Repository\BugReportRepository;
use App\Support\Exporter;
use Throwable;

/**
 * Single responsibility controller for the bug report dashboard.
 *
 * Both the classic HTML dashboard and the CSV / JSON export flows live here;
 * the JSON REST API is served separately from api/reports.php.
 */
final class BugReportController
{
    /** @var array<string, mixed> */
    private array $config;

    public function __construct(
        private BugReportRepository $reports,
        private ActivityRepository $activities,
        private Request $request,
        private Session $session,
        private Flash $flash,
        private Logger $logger,
        array $config = []
    ) {
        $this->config = $config;
    }

    /**
     * GET: list reports with filters, sorting, pagination and (optionally)
     * stream a CSV or JSON export.
     */
    public function index(): void
    {
        $appName = (string) ($this->config['app_name'] ?? 'Bug Tracker');
        $appVersion = (string) ($this->config['version'] ?? '3.0.0');
        $owner = (string) ($this->config['owner'] ?? 'iXludaTech');
        $ownerUrl = (string) ($this->config['owner_url'] ?? 'https://github.com/iXludaTech');

        $search = trim((string) $this->request->query('search', ''));
        $status = trim((string) $this->request->query('status', ''));
        $priority = trim((string) $this->request->query('priority', ''));
        $sort = trim((string) $this->request->query('sort', 'created_at'));
        $direction = strtoupper(trim((string) $this->request->query('dir', 'desc')));
        $perPage = (int) $this->request->query('per_page', (int) ($this->config['per_page'] ?? 10));
        $perPage = max(5, min(50, $perPage));

        $allowedSortColumns = ['id', 'report_type', 'email', 'status', 'priority', 'created_at', 'updated_at'];
        if (!in_array($sort, $allowedSortColumns, true)) {
            $sort = 'created_at';
        }
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            $direction = 'DESC';
        }

        $statusFilter = in_array($status, BugReport::STATUSES, true) ? $status : '';
        $priorityFilter = in_array($priority, BugReport::PRIORITIES, true) ? $priority : '';

        $total = $this->reports->countFiltered(
            $search,
            $statusFilter !== '' ? $statusFilter : null,
            $priorityFilter !== '' ? $priorityFilter : null
        );

        $queryString = http_build_query([
            'search' => $search,
            'status' => $statusFilter,
            'priority' => $priorityFilter,
            'sort' => $sort,
            'dir' => $direction,
            'per_page' => $perPage,
        ]);

        $page = max(1, (int) $this->request->query('page', 1));
        $paginator = new Paginator($total, $perPage, $page, $queryString);

        $bugReports = $this->reports->findFiltered(
            $search,
            $statusFilter !== '' ? $statusFilter : null,
            $priorityFilter !== '' ? $priorityFilter : null,
            $sort,
            $direction,
            $perPage,
            $paginator->offset()
        );

        $format = strtolower(trim((string) $this->request->query('export', '')));
        if (in_array($format, ['csv', 'json'], true)) {
            $this->export($bugReports, $format);
            return;
        }

        $stats = $this->reports->stats();
        $recentActivities = $this->activities->recent((int) ($this->config['recent_activities'] ?? 8));
        $csrfToken = $this->session->token();

        $oldInput = $this->session->get('old_input', []);
        $this->session->remove('old_input');

        $flashSuccess = $this->flash->get('success');
        $flashError = $this->flash->get('error');
        $flashInfo = $this->flash->get('info');
        $flashWarning = $this->flash->get('warning');

        require dirname(__DIR__, 3) . '/Resources/views/index.php';
    }

    /**
     * POST `add`: validate and persist a new bug report.
     */
    public function store(): void
    {
        $data = $this->sanitizeInput(['reportType', 'email', 'link', 'message', 'status', 'priority']);

        $validator = new Validator();
        if (!$validator->validate($data, $this->buildRules())) {
            $this->session->set('old_input', $data);
            $this->flash->error('Could not save the report: ' . implode(' ', array_map(
                static fn (array $messages): string => $messages[0],
                $validator->errors()
            )));
            return;
        }

        try {
            $report = $this->reportFrom($data);
            $created = $this->reports->create($report);

            $this->activities->log(
                Activity::ACTION_CREATED,
                $created->getId(),
                'New ' . BugReport::reportTypeLabel($created->getReportType()) . ' report from ' . $created->getEmail() . '.'
            );
            $this->logger->info('Bug report created', ['id' => $created->getId(), 'type' => $created->getReportType()]);
            $this->flash->success('Bug report created successfully.');
        } catch (Throwable $exception) {
            $this->logger->critical($exception->getMessage(), ['context' => $data]);
            $this->flash->error('An unexpected error occurred while saving the report.');
        }
    }

    /**
     * POST `update`: validate and persist changes to an existing report.
     */
    public function update(): void
    {
        $reportId = (int) $this->request->post('reportId');
        $data = $this->sanitizeInput(['reportType', 'email', 'link', 'message', 'status', 'priority']);

        $validator = new Validator();
        if ($reportId <= 0 || !$validator->validate($data, $this->buildRules())) {
            $this->flash->error('Could not update the report: please check the submitted values.');
            return;
        }

        try {
            $report = $this->reports->find($reportId);
            if ($report === null) {
                $this->flash->error('The report you tried to edit no longer exists.');
                return;
            }

            $report
                ->setReportType($data['reportType'])
                ->setEmail($data['email'])
                ->setLink($data['link'])
                ->setMessage($data['message'])
                ->setStatus($data['status'])
                ->setPriority($data['priority']);

            $updated = $this->reports->update($report);

            $this->activities->log(
                Activity::ACTION_UPDATED,
                $updated->getId(),
                'Report #' . $updated->getId() . ' updated to ' . BugReport::statusLabel($updated->getStatus()) . '.'
            );
            $this->logger->info('Bug report updated', ['id' => $updated->getId(), 'type' => $updated->getReportType()]);
            $this->flash->success('Bug report updated successfully.');
        } catch (Throwable $exception) {
            $this->logger->critical($exception->getMessage(), ['report_id' => $reportId]);
            $this->flash->error('An unexpected error occurred while updating the report.');
        }
    }

    /**
     * POST `delete`: remove a single report.
     */
    public function destroy(): void
    {
        $reportId = (int) $this->request->post('reportId');

        if ($reportId <= 0) {
            $this->flash->error('Invalid report identifier.');
            return;
        }

        try {
            $report = $this->reports->find($reportId);
            if ($report === null) {
                $this->flash->error('The report you tried to delete no longer exists.');
                return;
            }

            $this->reports->delete($report);

            $this->activities->log(
                Activity::ACTION_DELETED,
                $report->getId(),
                'Report #' . $report->getId() . ' (' . BugReport::reportTypeLabel($report->getReportType()) . ') deleted.'
            );
            $this->logger->info('Bug report deleted', ['id' => $report->getId(), 'type' => $report->getReportType()]);
            $this->flash->success('Bug report deleted successfully.');
        } catch (Throwable $exception) {
            $this->logger->critical($exception->getMessage(), ['report_id' => $reportId]);
            $this->flash->error('An unexpected error occurred while deleting the report.');
        }
    }

    /**
     * POST `bulk`: apply an action (delete or set status) to a set of reports.
     */
    public function bulk(): void
    {
        $action = trim((string) $this->request->post('bulk', ''));
        $selected = (array) $this->request->post('selected', []);
        $ids = array_values(array_filter(
            array_map('intval', $selected),
            static fn (int $id): bool => $id > 0
        ));

        if ($action === '' || $ids === []) {
            $this->flash->warning('No reports were selected.');
            return;
        }

        try {
            if ($action === 'delete') {
                $this->bulkDelete($ids);
                return;
            }

            if ($action === 'update') {
                $status = trim((string) $this->request->post('bulkStatus', ''));
                if (!in_array($status, BugReport::STATUSES, true)) {
                    $this->flash->error('Invalid target status for the bulk update.');
                    return;
                }
                $this->bulkStatus($ids, $status);
                return;
            }

            $this->flash->error('Unknown bulk action.');
        } catch (Throwable $exception) {
            $this->logger->critical($exception->getMessage(), ['action' => $action, 'ids' => $ids]);
            $this->flash->error('An unexpected error occurred during the bulk operation.');
        }
    }

    private function bulkDelete(array $ids): void
    {
        $deleted = 0;
        foreach ($ids as $id) {
            $report = $this->reports->find($id);
            if ($report === null) {
                continue;
            }
            $this->reports->delete($report);
            $deleted++;
        }

        $this->activities->log(
            Activity::ACTION_BULK,
            null,
            'Bulk deleted ' . $deleted . ' report(s).',
            ['action' => 'delete', 'ids' => $ids]
        );
        $this->logger->info('Bulk delete', ['count' => $deleted, 'ids' => $ids]);
        $this->flash->success($deleted . ' report(s) deleted successfully.');
    }

    private function bulkStatus(array $ids, string $status): void
    {
        $updated = 0;
        foreach ($ids as $id) {
            $report = $this->reports->find($id);
            if ($report === null) {
                continue;
            }
            $report->setStatus($status);
            $this->reports->update($report);
            $updated++;
        }

        $this->activities->log(
            Activity::ACTION_BULK,
            null,
            'Bulk updated ' . $updated . ' report(s) to ' . BugReport::statusLabel($status) . '.',
            ['action' => 'status', 'status' => $status, 'ids' => $ids]
        );
        $this->logger->info('Bulk status update', ['count' => $updated, 'status' => $status, 'ids' => $ids]);
        $this->flash->success($updated . ' report(s) updated to ' . BugReport::statusLabel($status) . '.');
    }

    private function export(array $bugReports, string $format): void
    {
        $rows = [];
        foreach ($bugReports as $report) {
            $rows[] = [
                'id' => $report->getId(),
                'report_type' => $report->getReportType(),
                'email' => $report->getEmail(),
                'message' => $report->getMessage(),
                'link' => (string) $report->getLink(),
                'status' => $report->getStatus(),
                'priority' => $report->getPriority(),
                'created_at' => (string) $report->getCreatedAt(),
                'updated_at' => (string) $report->getUpdatedAt(),
            ];
        }

        $stamp = date('Y-m-d_His');

        if ($format === 'csv') {
            Response::make(Exporter::csv($rows), 200, 'text/csv; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="bug-reports-' . $stamp . '.csv"')
                ->send();
            return;
        }

        Response::make(Exporter::json($rows), 200, 'application/json; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="bug-reports-' . $stamp . '.json"')
            ->send();
    }

    private function sanitizeInput(array $fields): array
    {
        $clean = [];
        foreach ($fields as $field) {
            $value = $this->request->post($field);
            $clean[$field] = is_string($value) ? trim($value) : $value;
        }
        return $clean;
    }

    private function buildRules(): array
    {
        return [
            'reportType' => 'required|in:' . implode(',', BugReport::REPORT_TYPES),
            'email' => 'required|email|max:254',
            'message' => 'required|min:10|max:2000',
            'link' => 'url|max:500',
            'status' => 'required|in:' . implode(',', BugReport::STATUSES),
            'priority' => 'required|in:' . implode(',', BugReport::PRIORITIES),
        ];
    }

    private function reportFrom(array $data): BugReport
    {
        return (new BugReport())
            ->setReportType($data['reportType'])
            ->setEmail($data['email'])
            ->setLink($data['link'])
            ->setMessage($data['message'])
            ->setStatus($data['status'])
            ->setPriority($data['priority']);
    }
}
