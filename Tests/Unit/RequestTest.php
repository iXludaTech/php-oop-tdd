<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Request;
use PHPUnit\Framework\TestCase;

class RequestTest extends TestCase
{
    public function testItReadsQueryAndPostValues(): void
    {
        $request = Request::create(
            ['page' => '3', 'search' => 'video'],
            ['email' => 'a@b.com'],
            ['REQUEST_METHOD' => 'POST']
        );

        self::assertSame('3', $request->query('page'));
        self::assertSame('video', $request->query('search'));
        self::assertSame('a@b.com', $request->post('email'));
        self::assertSame('a@b.com', $request->input('email'));
        self::assertSame('video', $request->input('search'));
    }

    public function testItDetectsHttpMethod(): void
    {
        $post = Request::create([], [], ['REQUEST_METHOD' => 'POST']);
        $get = Request::create([], [], ['REQUEST_METHOD' => 'GET']);

        self::assertTrue($post->isPost());
        self::assertFalse($post->isGet());
        self::assertTrue($get->isGet());
        self::assertSame('GET', $get->method());
    }

    public function testItFallsBackToGetMethod(): void
    {
        $request = Request::create();

        self::assertSame('GET', $request->method());
        self::assertTrue($request->isGet());
    }

    public function testItReturnsDefaultWhenKeyIsMissing(): void
    {
        $request = Request::create();

        self::assertNull($request->query('missing'));
        self::assertSame('fallback', $request->input('missing', 'fallback'));
    }

    public function testItDetectsMethodHelperAndAjax(): void
    {
        $post = Request::create([], [], ['REQUEST_METHOD' => 'POST', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        self::assertTrue($post->isMethod('post'));
        self::assertTrue($post->isAjax());

        $get = Request::create();
        self::assertTrue($get->isMethod('GET'));
        self::assertFalse($get->isAjax());
    }

    public function testItResolvesTheRequestPath(): void
    {
        $request = Request::create([], [], ['REQUEST_URI' => '/api/reports.php?status=new']);

        self::assertSame('/api/reports.php', $request->path());

        $root = Request::create();
        self::assertSame('/', $root->path());
    }

    public function testItReadsHttpHeaders(): void
    {
        $request = Request::create([], [], ['HTTP_X_API_TOKEN' => 'abc123']);

        self::assertSame('abc123', $request->header('X-Api-Token'));
        self::assertNull($request->header('X-Missing'));
    }

    public function testItParsesJsonBody(): void
    {
        $request = Request::create(
            [],
            [],
            ['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/json'],
            '{"report_type":"video","email":"a@b.com"}'
        );

        self::assertSame('video', $request->json()['report_type']);
        self::assertSame('a@b.com', $request->json()['email']);
    }

    public function testJsonBodyReturnsEmptyArrayForNonJsonRequests(): void
    {
        $request = Request::create([], ['email' => 'a@b.com'], ['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded']);

        self::assertSame([], $request->json());
    }
}
