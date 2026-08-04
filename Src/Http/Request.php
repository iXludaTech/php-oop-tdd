<?php

declare(strict_types=1);

namespace App\Http;

class Request
{
    private function __construct(
        private array $query,
        private array $post,
        private array $server,
        private string $body = ''
    ) {
    }

    public static function capture(): self
    {
        return new self($_GET, $_POST, $_SERVER, (string) file_get_contents('php://input'));
    }

    public static function create(array $query = [], array $post = [], array $server = [], string $body = ''): self
    {
        return new self($query, $post, $server, $body);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->post);
    }

    public function method(): string
    {
        return strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method() === 'GET';
    }

    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    public function isAjax(): bool
    {
        return strtolower((string) ($this->server['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    /**
     * The path component of the request URI (without the query string).
     */
    public function path(): string
    {
        $path = (string) parse_url($this->uri(), PHP_URL_PATH);
        return $path === '' ? '/' : $path;
    }

    /**
     * Read a single HTTP header from the server globals.
     */
    public function header(string $name, mixed $default = null): mixed
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? $default;
    }

    /**
     * Decode a JSON request body (application/json) into an array.
     */
    public function json(): array
    {
        $contentType = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
        if (!str_contains($contentType, 'application/json')) {
            return [];
        }

        $raw = $this->body;
        if ($raw === '') {
            $raw = (string) file_get_contents('php://input');
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The full request URI (path + query string) used for safe redirects.
     */
    public function uri(): string
    {
        return (string) ($this->server['REQUEST_URI'] ?? '/');
    }
}
