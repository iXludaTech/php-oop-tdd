<?php

declare(strict_types=1);

namespace App\Logger;

use App\Contracts\LoggerInterface;
use App\Exception\InvalidLogLevelArgument;
use App\Helpers\App;
use DateTimeImmutable;
use ReflectionClass;
use RuntimeException;

class Logger implements LoggerInterface
{
    public function emergency(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::EMERGENCY, $message, $context);
    }

    public function alert(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::ALERT, $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::CRITICAL, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::ERROR, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::WARNING, $message, $context);
    }

    public function notice(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::NOTICE, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::INFO, $message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->addRecord(LogLevel::DEBUG, $message, $context);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $reflection = new ReflectionClass(LogLevel::class);
        $validLogLevels = $reflection->getConstants();

        if (!in_array($level, $validLogLevels, true)) {
            throw new InvalidLogLevelArgument($level, $validLogLevels);
        }

        $this->addRecord($level, $message, $context);
    }

    private function addRecord(string $level, string $message, array $context = []): void
    {
        $application = new App();
        $logPath = $this->resolvePath($application->getLogPath());

        if (!is_dir($logPath) && !mkdir($logPath, 0777, true) && !is_dir($logPath)) {
            throw new RuntimeException(sprintf('Log directory "%s" could not be created', $logPath));
        }

        $date = $application->getServerTime()->format('Y-m-d H:i:s');
        $details = sprintf(
            "[%s] %s: %s %s%s",
            $date,
            strtoupper($level),
            $message,
            json_encode($context, JSON_UNESCAPED_SLASHES),
            PHP_EOL
        );

        $fileName = sprintf(
            '%s/%s-%s.log',
            $logPath,
            $application->getEnvironment(),
            (new DateTimeImmutable())->format('j.n.Y')
        );

        file_put_contents($fileName, $details, FILE_APPEND);
    }

    private function resolvePath(string $logPath): string
    {
        $isAbsolute = str_starts_with($logPath, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $logPath) === 1;

        if (!$isAbsolute) {
            $logPath = __DIR__ . '/../../' . ltrim($logPath, '/\\');
        }

        return rtrim($logPath, '/\\');
    }
}
