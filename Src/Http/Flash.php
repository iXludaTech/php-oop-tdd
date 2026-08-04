<?php

declare(strict_types=1);

namespace App\Http;

class Flash
{
    private const TYPE_ERROR = 'error';
    private const TYPE_SUCCESS = 'success';
    private const TYPE_INFO = 'info';
    private const TYPE_WARNING = 'warning';

    public function __construct(private Session $session)
    {
    }

    public function success(string $message): void
    {
        $this->set(self::TYPE_SUCCESS, $message);
    }

    public function error(string $message): void
    {
        $this->set(self::TYPE_ERROR, $message);
    }

    public function info(string $message): void
    {
        $this->set(self::TYPE_INFO, $message);
    }

    public function warning(string $message): void
    {
        $this->set(self::TYPE_WARNING, $message);
    }

    public function get(string $type): ?string
    {
        $key = $this->key($type);
        $message = $this->session->get($key);
        $this->session->remove($key);
        return is_string($message) ? $message : null;
    }

    public function has(string $type): bool
    {
        return $this->session->has($this->key($type));
    }

    private function set(string $type, string $message): void
    {
        $this->session->set($this->key($type), $message);
    }

    private function key(string $type): string
    {
        return 'flash_' . $type;
    }
}
