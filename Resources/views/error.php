<?php

declare(strict_types=1);

use App\Helpers\Config;

$config = Config::get('app');
$appName = $config['app_name'] ?? 'Bug Tracker';
$owner = $config['owner'] ?? 'iXludaTech';
$ownerUrl = $config['owner_url'] ?? 'https://github.com/iXludaTech';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database connection error · <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f6f8fa; min-height: 100vh; display: flex; align-items: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-sm border-0 mx-auto" style="max-width: 560px;">
            <div class="card-body p-4 text-center">
                <i class="bi bi-database-exclamation text-danger" style="font-size: 3rem;"></i>
                <h1 class="h4 mt-3">Unable to connect to the database</h1>
                <p class="text-muted">
                    The application could not reach the database. Check your
                    <code>.env</code> file (or <code>Src/Configs/database.php</code>) and make sure MySQL is running.
                </p>
                <a class="btn btn-primary" href="index.php">Try again</a>
                <p class="text-muted small mt-3 mb-0">
                    &copy; <?= date('Y') ?> <a class="text-decoration-none" href="<?= e($ownerUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($owner) ?></a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
