<?php
/**
 * Main dashboard view.
 *
 * Available variables: $appName, $appVersion, $owner, $ownerUrl, $bugReports,
 * $paginator, $stats, $recentActivities, $search, $status, $priority, $sort,
 * $direction, $perPage, $csrfToken, $oldInput, $flashSuccess, $flashError,
 * $flashInfo, $flashWarning.
 */

declare(strict_types=1);

use App\Entity\BugReport;

$sortUrl = static function (string $column) use ($sort, $direction, $search, $status, $priority, $perPage): string {
    $dir = ($sort === $column && $direction === 'ASC') ? 'desc' : 'asc';
    return 'index.php?' . http_build_query([
        'search' => $search,
        'status' => $status,
        'priority' => $priority,
        'sort' => $column,
        'dir' => $dir,
        'per_page' => $perPage,
    ]);
};

$sortIndicator = static function (string $column) use ($sort, $direction): string {
    if ($sort !== $column) {
        return '';
    }
    return $direction === 'ASC' ? ' &uarr;' : ' &darr;';
};

$statusBadge = static function (string $status): string {
    $classes = [
        BugReport::STATUS_NEW => 'text-bg-primary',
        BugReport::STATUS_OPEN => 'text-bg-warning',
        BugReport::STATUS_RESOLVED => 'text-bg-success',
        BugReport::STATUS_CLOSED => 'text-bg-secondary',
    ];
    return 'badge rounded-pill ' . ($classes[$status] ?? 'text-bg-light border');
};

$priorityBadge = static function (string $priority): string {
    $classes = [
        BugReport::PRIORITY_LOW => 'text-bg-light border text-dark',
        BugReport::PRIORITY_MEDIUM => 'text-bg-info',
        BugReport::PRIORITY_HIGH => 'text-bg-warning',
        BugReport::PRIORITY_CRITICAL => 'text-bg-danger',
    ];
    return 'badge rounded-pill ' . ($classes[$priority] ?? 'text-bg-light border');
};

$activityIcon = static function (string $action): string {
    return match ($action) {
        'created' => 'bi-plus-circle text-success',
        'updated' => 'bi-pencil-square text-primary',
        'deleted' => 'bi-trash text-danger',
        'bulk' => 'bi-collection text-warning',
        default => 'bi-circle text-muted',
    };
};

$activityLabel = static function (string $action): string {
    return match ($action) {
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'bulk' => 'Bulk',
        default => 'Activity',
    };
};
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="A modern Object Oriented PHP bug tracking application by iXludaTech.">
    <title><?= e($appName) ?> · Manage Bug Reports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="Resources/css/styles.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-bug-fill"></i>
            <span><?= e($appName) ?></span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="navbar-text d-none d-md-inline">
                <i class="bi bi-buildings"></i> Powered by <strong><?= e($owner) ?></strong>
            </span>
            <button type="button" class="btn btn-sm btn-outline-light border-0 theme-toggle" id="themeToggle" title="Toggle dark mode">
                <i class="bi bi-moon-stars"></i>
            </button>
        </div>
    </div>
</nav>

<main class="container py-4">

    <!-- Flash toasts -->
    <?php foreach ([
        'success' => ['text-bg-success', 'bi-check-circle', $flashSuccess ?? ''],
        'error' => ['text-bg-danger', 'bi-exclamation-triangle', $flashError ?? ''],
        'info' => ['text-bg-info', 'bi-info-circle', $flashInfo ?? ''],
        'warning' => ['text-bg-warning', 'bi-exclamation-triangle', $flashWarning ?? ''],
    ] as $type => [$bg, $icon, $message]): ?>
        <?php if ($message !== ''): ?>
            <div class="toast-container position-fixed top-0 end-0 p-3">
                <div class="toast align-items-center <?= $bg ?> border-0" role="alert" data-bs-autohide="true" data-bs-delay="<?= $type === 'error' ? 8000 : 4000 ?>">
                    <div class="d-flex">
                        <div class="toast-body"><i class="bi <?= $icon ?> me-1"></i> <?= e($message) ?></div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Stats -->
    <section class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card stat-card border-0 h-100">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-collection"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['total']) ?></div>
                        <div class="stat-label">Total Reports</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card stat-card border-0 h-100">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="stat-icon bg-info-subtle text-info"><i class="bi bi-plus-circle"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['new']) ?></div>
                        <div class="stat-label">New</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card stat-card border-0 h-100">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-lightning-charge"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['open']) ?></div>
                        <div class="stat-label">Open</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card stat-card border-0 h-100">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-octagon"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['high_priority'] + $stats['critical_priority']) ?></div>
                        <div class="stat-label">High / Critical</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card stat-card border-0 h-100">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['resolved']) ?></div>
                        <div class="stat-label">Resolved</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card stat-card border-0 h-100">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-calendar-day"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['today']) ?></div>
                        <div class="stat-label">Reported Today</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Toolbar -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header app-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h1 class="h4 mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-bug"></i> Manage <span class="text-primary">Bug Reports</span>
            </h1>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e('index.php?' . http_build_query(array_merge([
                    'search' => $search,
                    'status' => $status,
                    'priority' => $priority,
                    'sort' => $sort,
                    'dir' => $direction,
                    'per_page' => $perPage,
                ], ['export' => 'csv']))) ?>" class="btn btn-sm btn-outline-secondary" title="Export filtered results as CSV">
                    <i class="bi bi-filetype-csv"></i> CSV
                </a>
                <a href="<?= e('index.php?' . http_build_query(array_merge([
                    'search' => $search,
                    'status' => $status,
                    'priority' => $priority,
                    'sort' => $sort,
                    'dir' => $direction,
                    'per_page' => $perPage,
                ], ['export' => 'json']))) ?>" class="btn btn-sm btn-outline-secondary" title="Export filtered results as JSON">
                    <i class="bi bi-filetype-json"></i> JSON
                </a>
                <button class="btn btn-success btn-add" data-bs-toggle="modal" data-bs-target="#addBugReportModal">
                    <i class="bi bi-plus-lg"></i> Add Report
                </button>
            </div>
        </div>
        <div class="card-body">
            <form method="get" action="index.php" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small text-muted" for="search">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Email, message, type or link&hellip;">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted" for="status">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All</option>
                        <?php foreach (BugReport::STATUSES as $value): ?>
                            <option value="<?= e($value) ?>" <?= selected($status, $value) ?>><?= e(BugReport::statusLabel($value)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted" for="priority">Priority</label>
                    <select id="priority" name="priority" class="form-select">
                        <option value="">All</option>
                        <?php foreach (BugReport::PRIORITIES as $value): ?>
                            <option value="<?= e($value) ?>" <?= selected($priority, $value) ?>><?= e(BugReport::priorityLabel($value)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted" for="per_page">Per page</label>
                    <select id="per_page" name="per_page" class="form-select">
                        <?php foreach ([5, 10, 15, 25, 50] as $value): ?>
                            <option value="<?= $value ?>" <?= selected($perPage, $value) ?>><?= $value ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="index.php" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-circle"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-9">
            <?php if (!empty($bugReports)): ?>
                <!-- Bulk actions + table -->
                <form method="post" action="index.php" id="bulkForm">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div class="card shadow-sm border-0">
                        <div class="card-header app-card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
                            <span class="small text-muted"><i class="bi bi-check2-square me-1"></i>Selected: <strong id="selectedCount">0</strong></span>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <select name="bulkStatus" id="bulkStatus" class="form-select form-select-sm" style="width:auto;">
                                    <?php foreach (BugReport::STATUSES as $statusValue): ?>
                                        <option value="<?= e($statusValue) ?>"><?= e(BugReport::statusLabel($statusValue)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="bulk" value="update" class="btn btn-sm btn-primary">
                                    <i class="bi bi-arrow-repeat"></i> Set status
                                </button>
                                <button type="submit" name="bulk" value="delete" id="bulkDelete" class="btn btn-sm btn-danger">
                                    <i class="bi bi-trash"></i> Delete selected
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                <tr>
                                    <th class="ps-4" style="width:44px;">
                                        <input type="checkbox" class="form-check-input" id="selectAll" title="Select all">
                                    </th>
                                    <th style="width:70px;">#</th>
                                    <th><a class="sort-link" href="<?= e($sortUrl('report_type')) ?>">Type<?= $sortIndicator('report_type') ?></a></th>
                                    <th><a class="sort-link" href="<?= e($sortUrl('email')) ?>">Email<?= $sortIndicator('email') ?></a></th>
                                    <th>Message</th>
                                    <th>Link</th>
                                    <th><a class="sort-link" href="<?= e($sortUrl('status')) ?>">Status<?= $sortIndicator('status') ?></a></th>
                                    <th><a class="sort-link" href="<?= e($sortUrl('priority')) ?>">Priority<?= $sortIndicator('priority') ?></a></th>
                                    <th><a class="sort-link" href="<?= e($sortUrl('created_at')) ?>">Created<?= $sortIndicator('created_at') ?></a></th>
                                    <th class="pe-4 text-end" style="width:110px;">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($bugReports as $report): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <input type="checkbox" class="form-check-input row-check" name="selected[]" value="<?= (int) $report->getId() ?>">
                                        </td>
                                        <td class="text-muted">#<?= (int) $report->getId() ?></td>
                                        <td>
                                            <span class="badge rounded-pill text-bg-light border"><?= e(BugReport::reportTypeLabel($report->getReportType())) ?></span>
                                        </td>
                                        <td><a class="text-decoration-none" href="mailto:<?= e($report->getEmail()) ?>"><?= e($report->getEmail()) ?></a></td>
                                        <td class="message-cell" title="<?= e($report->getMessage()) ?>"><?= e($report->getMessage()) ?></td>
                                        <td>
                                            <?php if ($report->getLink()): ?>
                                                <a class="text-decoration-none" href="<?= e($report->getLink()) ?>" target="_blank" rel="noopener noreferrer">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i><?= e(parse_url($report->getLink(), PHP_URL_HOST) ?: $report->getLink()) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="<?= $statusBadge($report->getStatus()) ?>"><?= e(BugReport::statusLabel($report->getStatus())) ?></span></td>
                                        <td><span class="<?= $priorityBadge($report->getPriority()) ?>"><?= e(BugReport::priorityLabel($report->getPriority())) ?></span></td>
                                        <td class="text-muted small"><?= e(date('M j, Y g:i A', strtotime((string) $report->getCreatedAt()))) ?></td>
                                        <td class="pe-4 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-warning btn-icon" title="Edit"
                                                    data-bs-toggle="modal" data-bs-target="#updateReportModal-<?= (int) $report->getId() ?>">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-icon" title="Delete"
                                                    data-bs-toggle="modal" data-bs-target="#deleteReportModal-<?= (int) $report->getId() ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small text-muted">
                                Showing <strong><?= $paginator->firstItem() ?></strong>&ndash;<strong><?= $paginator->lastItem() ?></strong>
                                of <strong><?= number_format($paginator->total()) ?></strong> report<?= $paginator->total() === 1 ? '' : 's' ?>
                            </div>
                            <?php if ($paginator->hasPages()): ?>
                                <nav aria-label="Pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item <?= $paginator->hasPrevious() ? '' : 'disabled' ?>">
                                            <a class="page-link" href="<?= e($paginator->url($paginator->previousPage())) ?>">&laquo;</a>
                                        </li>
                                        <?php foreach ($paginator->pageLinks() as $link): ?>
                                            <?php if ($link === '...'): ?>
                                                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                                            <?php else: ?>
                                                <li class="page-item <?= $link === $paginator->currentPage() ? 'active' : '' ?>">
                                                    <a class="page-link" href="<?= e($paginator->url((int) $link)) ?>"><?= (int) $link ?></a>
                                                </li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                        <li class="page-item <?= $paginator->hasNext() ? '' : 'disabled' ?>">
                                            <a class="page-link" href="<?= e($paginator->url($paginator->nextPage())) ?>">&raquo;</a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <!-- Empty state -->
                <div class="card shadow-sm border-0">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox display-6 text-muted d-block mb-2"></i>
                        <p class="text-muted mb-1">No bug reports found.</p>
                        <?php if ($search !== '' || $status !== '' || $priority !== ''): ?>
                            <a href="index.php" class="btn btn-sm btn-outline-secondary">Clear filters</a>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#addBugReportModal">
                                <i class="bi bi-plus-lg"></i> Create your first report
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-3">
            <!-- Recent activity -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header app-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-activity text-primary"></i>
                    <span class="fw-semibold">Recent Activity</span>
                </div>
                <ul class="list-group list-group-flush">
                    <?php if (empty($recentActivities)): ?>
                        <li class="list-group-item text-muted small">No activity yet.</li>
                    <?php else: ?>
                        <?php foreach ($recentActivities as $activity): ?>
                            <li class="list-group-item d-flex gap-2">
                                <i class="bi <?= $activityIcon($activity->getAction()) ?> mt-1"></i>
                                <div class="small">
                                    <div class="text-muted text-uppercase" style="font-size:.68rem;"><?= $activityLabel($activity->getAction()) ?></div>
                                    <div><?= e($activity->getMessage()) ?></div>
                                    <div class="text-muted" style="font-size:.75rem;">
                                        <i class="bi bi-clock"></i> <?= e(date('M j, Y g:i A', strtotime((string) $activity->getCreatedAt()))) ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Insights -->
            <div class="card shadow-sm border-0">
                <div class="card-header app-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-graph-up text-primary"></i>
                    <span class="fw-semibold">Insights</span>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted small">Avg. age of open reports</span>
                        <span class="fw-semibold"><?= number_format($stats['avg_open_days'], 1) ?> days</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small">Oldest open report</span>
                        <span class="fw-semibold"><?= $stats['oldest_open'] ? e(date('M j, Y', strtotime((string) $stats['oldest_open']))) : '&mdash;' ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center text-muted small mt-5">
        <i class="bi bi-bug"></i> <?= e($appName) ?> v<?= e($appVersion) ?> &mdash; Crafted with PHP, OOP &amp; TDD by
        <a class="text-decoration-none" href="<?= e($ownerUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($owner) ?></a>
    </footer>
</main>

<!-- Add Report Modal -->
<div class="modal fade" id="addBugReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="index.php" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle text-success"></i> Submit Bug Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <?= (new App\Security\Honeypot())->render() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="add_reportType">Report Type <span class="text-danger">*</span></label>
                            <select id="add_reportType" name="reportType" class="form-select" required>
                                <?php foreach (BugReport::REPORT_TYPES as $type): ?>
                                    <option value="<?= e($type) ?>" <?= selected($oldInput['reportType'] ?? '', $type) ?>>
                                        <?= e(BugReport::reportTypeLabel($type)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="add_priority">Priority <span class="text-danger">*</span></label>
                            <select id="add_priority" name="priority" class="form-select" required>
                                <?php foreach (BugReport::PRIORITIES as $priorityValue): ?>
                                    <option value="<?= e($priorityValue) ?>" <?= selected($oldInput['priority'] ?? BugReport::PRIORITY_LOW, $priorityValue) ?>>
                                        <?= e(BugReport::priorityLabel($priorityValue)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="add_email">Email <span class="text-danger">*</span></label>
                            <input type="email" id="add_email" name="email" class="form-control"
                                   value="<?= e($oldInput['email'] ?? '') ?>" required autocomplete="email" placeholder="you@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="add_link">Link</label>
                            <input type="url" id="add_link" name="link" class="form-control"
                                   value="<?= e($oldInput['link'] ?? '') ?>" placeholder="https://example.com/page">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="add_message">Message <span class="text-danger">*</span></label>
                            <textarea id="add_message" name="message" class="form-control" rows="5"
                                      minlength="10" maxlength="2000" required
                                      placeholder="Describe the bug in as much detail as possible&hellip;"><?= e($oldInput['message'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="add_status">Status <span class="text-danger">*</span></label>
                            <select id="add_status" name="status" class="form-select" required>
                                <?php foreach (BugReport::STATUSES as $statusValue): ?>
                                    <option value="<?= e($statusValue) ?>" <?= selected($oldInput['status'] ?? BugReport::STATUS_NEW, $statusValue) ?>>
                                        <?= e(BugReport::statusLabel($statusValue)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add" value="1" class="btn btn-success"><i class="bi bi-check-lg"></i> Save Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Per-row Edit & Delete Modals -->
<?php foreach ($bugReports as $report): ?>
    <div class="modal fade" id="updateReportModal-<?= (int) $report->getId() ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form method="post" action="index.php">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil-square text-warning"></i> Edit Report #<?= (int) $report->getId() ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="reportId" value="<?= (int) $report->getId() ?>">
                        <?= (new App\Security\Honeypot())->render() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Report Type</label>
                                <select name="reportType" class="form-select" required>
                                    <?php foreach (BugReport::REPORT_TYPES as $type): ?>
                                        <option value="<?= e($type) ?>" <?= selected($report->getReportType(), $type) ?>>
                                            <?= e(BugReport::reportTypeLabel($type)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-select" required>
                                    <?php foreach (BugReport::PRIORITIES as $priorityValue): ?>
                                        <option value="<?= e($priorityValue) ?>" <?= selected($report->getPriority(), $priorityValue) ?>>
                                            <?= e(BugReport::priorityLabel($priorityValue)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= e($report->getEmail()) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Link</label>
                                <input type="url" name="link" class="form-control" value="<?= e($report->getLink() ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Message</label>
                                <textarea name="message" class="form-control" rows="5" minlength="10" maxlength="2000" required><?= e($report->getMessage()) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    <?php foreach (BugReport::STATUSES as $statusValue): ?>
                                        <option value="<?= e($statusValue) ?>" <?= selected($report->getStatus(), $statusValue) ?>>
                                            <?= e(BugReport::statusLabel($statusValue)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end text-muted small">
                                <span><i class="bi bi-clock"></i> Created: <?= e(date('M j, Y g:i A', strtotime((string) $report->getCreatedAt()))) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update" value="1" class="btn btn-primary"><i class="bi bi-check-lg"></i> Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteReportModal-<?= (int) $report->getId() ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="index.php">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger"><i class="bi bi-trash"></i> Delete Report #<?= (int) $report->getId() ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="reportId" value="<?= (int) $report->getId() ?>">
                        <p>Are you sure you want to delete this report?</p>
                        <p class="mb-1"><strong>Type:</strong> <?= e(BugReport::reportTypeLabel($report->getReportType())) ?></p>
                        <p class="mb-0"><strong>Message:</strong> <?= e(mb_strimwidth($report->getMessage(), 0, 120, '&hellip;')) ?></p>
                        <div class="alert alert-danger mt-3 mb-0 small"><i class="bi bi-exclamation-triangle"></i> This action cannot be undone.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete" value="1" class="btn btn-danger"><i class="bi bi-trash"></i> Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="Resources/js/scripts.js"></script>
</body>
</html>
