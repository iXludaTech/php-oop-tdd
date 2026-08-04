<?php

declare(strict_types=1);

namespace App\Exception;

use App\Helpers\App;
use App\Logger\Logger;
use Throwable;

class ExceptionHandler
{
    public function handle(Throwable $exception): void
    {
        $application = new App();

        (new Logger())->error(
            $exception->getMessage(),
            ['file' => $exception->getFile(), 'line' => $exception->getLine()]
        );

        http_response_code(500);

        if ($application->isDebugMode() && !$application->isRunningFromConsole()) {
            $this->renderDebugPage($exception);
        } elseif ($application->isDebugMode()) {
            $this->renderDebugText($exception);
        } else {
            $this->renderFriendlyPage();
        }

        exit(1);
    }

    public function convertWarningsAndNoticesToException($severity, $message, $file, $line)
    {
        throw new \ErrorException($message, 0, $severity, $file, $line);
    }

    private function renderDebugPage(Throwable $exception): void
    {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
        echo '<title>Application Error</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#f6f8fa;color:#24292f;padding:48px;max-width:900px;margin:0 auto}h1{color:#d1242f}pre{background:#fff;border:1px solid #d0d7de;border-radius:6px;padding:16px;overflow:auto}</style>';
        echo '</head><body>';
        echo '<h1>' . htmlspecialchars(get_class($exception)) . '</h1>';
        echo '<p><strong>' . htmlspecialchars($exception->getMessage()) . '</strong></p>';
        echo '<p>File: ' . htmlspecialchars($exception->getFile()) . ':' . $exception->getLine() . '</p>';
        echo '<pre>' . htmlspecialchars($exception->getTraceAsString()) . '</pre>';
        echo '</body></html>';
    }

    private function renderDebugText(Throwable $exception): void
    {
        echo sprintf(
            "%s: %s\nFile: %s:%d\n%s\n",
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
    }

    private function renderFriendlyPage(): void
    {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
        echo '<title>Something went wrong</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#f6f8fa;color:#24292f;text-align:center;padding-top:120px}</style>';
        echo '</head><body>';
        echo '<h1>500 — Something went wrong</h1>';
        echo '<p>Please try again later. If the problem persists, contact the application owner.</p>';
        echo '</body></html>';
    }
}
