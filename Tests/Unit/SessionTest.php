<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Session;
use PHPUnit\Framework\TestCase;

class SessionTest extends TestCase
{
    private Session $session;

    protected function setUp(): void
    {
        $this->session = new Session();
    }

    public function testItStoresAndRetrievesValues(): void
    {
        $this->session->set('user', 'iXludaTech');

        self::assertTrue($this->session->has('user'));
        self::assertSame('iXludaTech', $this->session->get('user'));
    }

    public function testItRemovesValues(): void
    {
        $this->session->set('user', 'iXludaTech');
        $this->session->remove('user');

        self::assertFalse($this->session->has('user'));
        self::assertNull($this->session->get('user'));
    }

    public function testItReturnsDefaultForMissingKey(): void
    {
        self::assertSame('default', $this->session->get('missing', 'default'));
    }

    public function testItGeneratesAndVerifiesCsrfTokens(): void
    {
        $token = $this->session->token();

        self::assertSame(64, strlen($token));
        self::assertSame($token, $this->session->token());
        self::assertTrue($this->session->verifyToken($token));
        self::assertFalse($this->session->verifyToken('invalid-token'));
        self::assertFalse($this->session->verifyToken(''));
        self::assertFalse($this->session->verifyToken(null));
    }
}
