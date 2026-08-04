<?php

declare(strict_types=1);

namespace App\Http;

/**
 * A minimal, dependency-free per-session rate limiter used to throttle
 * form submissions (a light anti-abuse / anti-spam measure).
 */
final class RateLimiter
{
    public function __construct(
        private Session $session,
        private int $maxAttempts = 10,
        private int $windowSeconds = 60
    ) {
        $this->maxAttempts = max(1, $maxAttempts);
        $this->windowSeconds = max(1, $windowSeconds);
    }

    public function allow(string $bucket = 'default'): bool
    {
        $hits = $this->hits($bucket);

        if (count($hits) >= $this->maxAttempts) {
            $this->session->set($this->key($bucket), $hits);
            return false;
        }

        $hits[] = time();
        $this->session->set($this->key($bucket), $hits);

        return true;
    }

    public function remaining(string $bucket = 'default'): int
    {
        return max(0, $this->maxAttempts - count($this->hits($bucket)));
    }

    public function reset(string $bucket = 'default'): void
    {
        $this->session->remove($this->key($bucket));
    }

    /**
     * @return list<int> Unix timestamps still inside the window.
     */
    private function hits(string $bucket): array
    {
        $stored = $this->session->get($this->key($bucket), []);
        $stored = is_array($stored) ? $stored : [];
        $now = time();

        $hits = array_values(array_filter(
            $stored,
            fn (mixed $timestamp): bool => is_int($timestamp) && $now - $timestamp < $this->windowSeconds
        ));

        return $hits;
    }

    private function key(string $bucket): string
    {
        return 'rate_limit_' . $bucket;
    }
}
