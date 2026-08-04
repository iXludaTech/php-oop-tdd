<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Request;
use App\Security\Honeypot;
use PHPUnit\Framework\TestCase;

class HoneypotTest extends TestCase
{
    public function testItPassesWhenTheTrapFieldIsEmpty(): void
    {
        $request = Request::create([], ['email' => 'a@b.com']);

        self::assertTrue((new Honeypot())->passes($request));
    }

    public function testItPassesWhenTheTrapFieldIsMissing(): void
    {
        $request = Request::create();

        self::assertTrue((new Honeypot())->passes($request));
    }

    public function testItFailsWhenTheTrapFieldIsFilled(): void
    {
        $request = Request::create([], [Honeypot::FIELD => 'https://spam.example.com']);

        self::assertFalse((new Honeypot())->passes($request));
    }

    public function testItRendersAHiddenInput(): void
    {
        $html = (new Honeypot())->render();

        self::assertStringContainsString('name="' . Honeypot::FIELD . '"', $html);
        self::assertStringContainsString('d-none', $html);
    }
}
