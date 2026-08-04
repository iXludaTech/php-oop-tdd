<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Response;
use PHPUnit\Framework\TestCase;

class ResponseTest extends TestCase
{
    public function testJsonResponseBodyIsValidJson(): void
    {
        $response = Response::json(['ok' => true], 201);

        self::assertSame(201, $response->status());

        $data = json_decode($response->body(), true);
        self::assertTrue($data['ok']);
    }

    public function testItBuildsACustomPayload(): void
    {
        $response = Response::make('data', 200, 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="x.csv"');

        self::assertSame(200, $response->status());
        self::assertSame('data', $response->body());
    }

    public function testEmptyAndNotFoundResponses(): void
    {
        self::assertSame(204, Response::empty()->status());
        self::assertSame(404, Response::notFound()->status());
        self::assertSame('Nope', Response::notFound('Nope')->body());
    }

    public function testSendEmitsTheBody(): void
    {
        $response = Response::make('hello-world');

        ob_start();
        $response->send();
        $output = (string) ob_get_clean();

        self::assertSame('hello-world', $output);
    }
}
