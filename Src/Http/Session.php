<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

class Session
{
    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $started = session_start();
            if ($started === false) {
                throw new RuntimeException('Unable to start the PHP session');
            }
        }
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function flush(): void
    {
        $_SESSION = [];
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public function verifyToken(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($this->token(), $token);
    }

    public function id(): string
    {
        return (string) session_id();
    }
}
