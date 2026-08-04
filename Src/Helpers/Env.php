<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/**
 * Minimal, dependency-free .env file loader.
 *
 * Populates a private static registry (also mirrored into $_ENV) so the
 * application configuration can be overridden without editing PHP files.
 */
final class Env
{
    private static array $vars = [];

    private function __construct()
    {
    }

    public static function load(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException(sprintf('Unable to read environment file: %s', $path));
        }

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip blank lines and comments.
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $position = strpos($line, '=');
            if ($position === false) {
                continue;
            }

            $key = trim(substr($line, 0, $position));
            $value = trim(substr($line, $position + 1));

            // Strip surrounding quotes.
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Support inline comments (space + #) for unquoted values.
            if (!str_starts_with($value, '"') && !str_starts_with($value, "'")) {
                if (($hash = strpos($value, ' #')) !== false) {
                    $value = substr($value, 0, $hash);
                }
            }

            self::$vars[$key] = $value;
            $_ENV[$key] = $value;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$vars)) {
            return self::cast(self::$vars[$key]);
        }

        $value = getenv($key);
        if ($value !== false) {
            return self::cast($value);
        }

        return $default;
    }

    public static function all(): array
    {
        return self::$vars;
    }

    public static function clear(): void
    {
        self::$vars = [];
    }

    private static function cast(string $value): mixed
    {
        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}
