<?php

declare(strict_types=1);

/**
 * One-command installer for the iXludaTech Bug Report App.
 *
 *   php bin/install.php        (or: composer run setup)
 *
 * What it does:
 *   1. Creates a `.env` file from `.env.example` when missing.
 *   2. Connects to MySQL using the values in `.env`.
 *   3. Creates the application and test databases when missing.
 *   4. Imports the full schema + seed data (store.sql) on a fresh install,
 *      or applies the missing `activities` audit table on upgrades.
 */

use App\Helpers\Env;

require __DIR__ . '/../vendor/autoload.php';

const INSTALL_ACTIVITIES_DDL = <<<'SQL'
CREATE TABLE IF NOT EXISTS `activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(20) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL DEFAULT 'bug_report',
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `message` VARCHAR(500) NOT NULL,
  `data` JSON DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_activities_created_at` (`created_at`),
  KEY `idx_activities_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

function installOut(string $message): void
{
    echo $message . PHP_EOL;
}

$root = dirname(__DIR__);
$envFile = $root . '/.env';
$exampleFile = $root . '/.env.example';
$storeFile = $root . '/store.sql';

// ---------------------------------------------------------------------------
// 1. Ensure a `.env` file exists.
// ---------------------------------------------------------------------------
if (!is_file($envFile)) {
    if (!is_file($exampleFile)) {
        fwrite(STDERR, 'Missing .env.example — cannot create .env' . PHP_EOL);
        exit(1);
    }
    copy($exampleFile, $envFile);
    installOut('Created .env from .env.example (edit it if your DB credentials differ).');
}

Env::load($envFile);

$host = (string) Env::get('DB_HOST', '127.0.0.1');
$port = (int) Env::get('DB_PORT', 3306);
$user = (string) Env::get('DB_USERNAME', 'root');
$pass = (string) Env::get('DB_PASSWORD', '');
$dbName = (string) Env::get('DB_NAME', 'bug_app');
$testDbName = (string) Env::get('DB_TEST_NAME', 'bug_app_testing');

// ---------------------------------------------------------------------------
// 2. Connect to the MySQL server.
// ---------------------------------------------------------------------------
try {
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
    $pdo = new PDO($serverDsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $exception) {
    fwrite(STDERR, 'Could not connect to MySQL: ' . $exception->getMessage() . PHP_EOL);
    fwrite(STDERR, 'Is MySQL running? Check DB_HOST / DB_PORT / DB_USERNAME / DB_PASSWORD in .env' . PHP_EOL);
    exit(1);
}

// ---------------------------------------------------------------------------
// 3. Create the databases when missing.
// ---------------------------------------------------------------------------
foreach ([$dbName, $testDbName] as $db) {
    $pdo->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $db
    ));
    installOut(sprintf('Ensured database `%s`.', $db));
}

// ---------------------------------------------------------------------------
// 4. Schema + seed.
// ---------------------------------------------------------------------------
function tableExists(PDO $pdo, string $db, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = :db AND table_name = :table'
    );
    $stmt->execute(['db' => $db, 'table' => $table]);

    return (int) $stmt->fetchColumn() > 0;
}

function ensureActivities(PDO $pdo, string $db): void
{
    $pdo->exec('USE `' . $db . '`');
    $pdo->exec(INSTALL_ACTIVITIES_DDL);
}

if (!tableExists($pdo, $dbName, 'reports')) {
    if (!is_file($storeFile)) {
        fwrite(STDERR, 'Missing store.sql — cannot import schema.' . PHP_EOL);
        exit(1);
    }

    $installPdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port),
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        ]
    );

    $installPdo->exec((string) file_get_contents($storeFile));
    installOut('Imported schema and seed data from store.sql.');
} else {
    ensureActivities($pdo, $dbName);
    installOut('Database already installed — applied latest schema (activities table).');
}

ensureActivities($pdo, $testDbName);

installOut('Setup complete. Start the app with: php -S 127.0.0.1:8000');
