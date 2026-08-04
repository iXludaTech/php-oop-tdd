<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

class HttpClient
{
    private int $timeout;

    public function __construct(int $timeout = 30)
    {
        $this->timeout = max(1, $timeout);
    }

    /**
     * @param array{headers?: string[], cookies?: string} $options
     * @return array{statusCode: int, content: string}
     */
    public function post(string $url, array $data = [], array $options = []): array
    {
        $curlOptions = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
        ];

        return $this->execute($url, $curlOptions, $options);
    }

    /**
     * POST a JSON-encoded payload (used by the JSON API tests).
     *
     * @param array{headers?: string[], cookies?: string} $options
     * @return array{statusCode: int, content: string}
     */
    public function json(string $url, array $data = [], array $options = []): array
    {
        $curlOptions = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => (string) json_encode($data),
        ];

        $options['headers'] = array_merge(
            ['Content-Type: application/json'],
            $options['headers'] ?? []
        );

        return $this->execute($url, $curlOptions, $options);
    }

    /**
     * @param array{headers?: string[], cookies?: string} $options
     * @return array{statusCode: int, content: string}
     */
    public function get(string $url, array $options = []): array
    {
        return $this->execute($url, [], $options);
    }

    /**
     * @param array<int, int|bool|string> $curlOptions
     * @param array{headers?: string[], cookies?: string} $options
     * @return array{statusCode: int, content: string}
     */
    private function execute(string $url, array $curlOptions, array $options): array
    {
        $handler = curl_init($url);
        if ($handler === false) {
            throw new RuntimeException('Unable to initialise a cURL handle');
        }

        curl_setopt_array($handler, $curlOptions + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'iXludaTech-BugReportApp/2.0',
            CURLOPT_HTTPHEADER => $options['headers'] ?? [],
        ]);

        if (isset($options['cookies'])) {
            curl_setopt($handler, CURLOPT_COOKIEJAR, $options['cookies']);
            curl_setopt($handler, CURLOPT_COOKIEFILE, $options['cookies']);
        }

        $content = curl_exec($handler);
        $statusCode = (int) curl_getinfo($handler, CURLINFO_HTTP_CODE);
        $error = curl_error($handler);
        curl_close($handler);

        if ($content === false) {
            throw new RuntimeException('cURL request failed: ' . $error);
        }

        return [
            'statusCode' => $statusCode,
            'content' => (string) $content,
        ];
    }
}
