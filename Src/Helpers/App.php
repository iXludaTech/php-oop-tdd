<?php

declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use RuntimeException;

class App
{
    private array $config;

    public function __construct()
    {
        $this->config = Config::get('app');
    }

    public function isDebugMode(): bool
    {
        return (bool) ($this->config['debug'] ?? false);
    }

    public function getEnvironment(): string
    {
        if ($this->isTestMode()) {
            return 'test';
        }

        return (string) ($this->config['env'] ?? 'production');
    }

    public function getLogPath(): string
    {
        return (string) ($this->config['log_path'] ?? __DIR__ . '/../Logger');
    }

    public function getTimezone(): string
    {
        return (string) ($this->config['timezone'] ?? 'UTC');
    }

    public function getVersion(): string
    {
        return (string) ($this->config['version'] ?? '1.0.0');
    }

    public function getPerPage(): int
    {
        $perPage = (int) ($this->config['per_page'] ?? 10);
        return max(5, min(50, $perPage));
    }

    public function isRunningFromConsole(): bool
    {
        return in_array(php_sapi_name(), ['cli', 'phpbg'], true);
    }

    public function getServerTime(): DateTimeInterface
    {
        return new DateTimeImmutable('now', new DateTimeZone($this->getTimezone()));
    }

    public function isTestMode(): bool
    {
        if (!defined('PHPUNIT_RUNNING') || !PHPUNIT_RUNNING) {
            return false;
        }

        return $this->isRunningFromConsole();
    }

    public function rootPath(): string
    {
        $root = realpath(__DIR__ . '/../..');
        if ($root === false) {
            throw new RuntimeException('Unable to resolve project root path');
        }
        return $root;
    }
}
