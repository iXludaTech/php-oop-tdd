<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\RateLimiter;
use App\Http\Session;
use PHPUnit\Framework\TestCase;

class RateLimiterTest extends TestCase
{
    private Session $session;
    private RateLimiter $limiter;

    protected function setUp(): void
    {
        $this->session = new Session();
        $this->limiter = new RateLimiter($this->session, 3, 60);
        $this->limiter->reset('rate_limit_test');
    }

    protected function tearDown(): void
    {
        $this->limiter->reset('rate_limit_test');
    }

    public function testItAllowsUpToTheLimitWithinTheWindow(): void
    {
        self::assertTrue($this->limiter->allow('rate_limit_test'));
        self::assertTrue($this->limiter->allow('rate_limit_test'));
        self::assertTrue($this->limiter->allow('rate_limit_test'));
        self::assertFalse($this->limiter->allow('rate_limit_test'));
    }

    public function testItTracksRemainingAttempts(): void
    {
        self::assertSame(3, $this->limiter->remaining('rate_limit_test'));

        $this->limiter->allow('rate_limit_test');
        self::assertSame(2, $this->limiter->remaining('rate_limit_test'));
    }

    public function testBucketsAreIsolated(): void
    {
        $this->limiter->allow('bucket_a');
        $this->limiter->allow('bucket_a');
        $this->limiter->allow('bucket_a');

        self::assertTrue($this->limiter->allow('bucket_b'));

        $this->limiter->reset('bucket_a');
        $this->limiter->reset('bucket_b');
    }

    public function testResetClearsTheWindow(): void
    {
        $this->limiter->allow('rate_limit_test');
        $this->limiter->allow('rate_limit_test');
        $this->limiter->allow('rate_limit_test');

        self::assertFalse($this->limiter->allow('rate_limit_test'));

        $this->limiter->reset('rate_limit_test');
        self::assertTrue($this->limiter->allow('rate_limit_test'));
    }
}
