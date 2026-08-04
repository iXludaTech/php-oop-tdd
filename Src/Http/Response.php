<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    /** @var array<string, string> */
    private array $headers = [];

    private function __construct(
        private string $body = '',
        private int $status = 200,
        private string $contentType = 'text/html; charset=UTF-8'
    ) {
    }

    public static function make(
        string $body = '',
        int $status = 200,
        string $contentType = 'text/html; charset=UTF-8'
    ): self {
        return new self($body, $status, $contentType);
    }

    public static function json(
        mixed $data,
        int $status = 200,
        int $flags = 0
    ): self {
        return new self(
            (string) json_encode(
                $data,
                $flags | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            $status,
            'application/json; charset=UTF-8'
        );
    }

    public static function empty(int $status = 204): self
    {
        return new self('', $status);
    }

    public static function notFound(string $message = 'Not Found'): self
    {
        return new self($message, 404, 'text/plain; charset=UTF-8');
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: ' . $this->contentType);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}
