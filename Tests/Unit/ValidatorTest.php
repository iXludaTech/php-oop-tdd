<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Validator;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    public function testItPassesValidData(): void
    {
        $validator = new Validator();

        $valid = $validator->validate([
            'email' => 'user@example.com',
            'message' => 'This is a valid message',
            'priority' => 'high',
        ], [
            'email' => 'required|email',
            'message' => 'required|min:10|max:100',
            'priority' => 'required|in:low,medium,high,critical',
        ]);

        self::assertTrue($valid);
        self::assertFalse($validator->hasErrors());
        self::assertSame([], $validator->errors());
    }

    public function testItRejectsMissingRequiredField(): void
    {
        $validator = new Validator();

        $valid = $validator->validate(['email' => ''], [
            'email' => 'required|email',
        ]);

        self::assertFalse($valid);
        self::assertNotNull($validator->first('email'));
    }

    public function testItRejectsInvalidEmailAndUrl(): void
    {
        $validator = new Validator();

        $valid = $validator->validate([
            'email' => 'not-an-email',
            'link' => 'not-a-url',
        ], [
            'email' => 'email',
            'link' => 'url',
        ]);

        self::assertFalse($valid);
        self::assertNotNull($validator->first('email'));
        self::assertNotNull($validator->first('link'));
    }

    public function testItEnforcesMinMaxLength(): void
    {
        $validator = new Validator();

        $valid = $validator->validate(['message' => 'short'], [
            'message' => 'min:10|max:50',
        ]);

        self::assertFalse($valid);
        self::assertStringContainsString('10', (string) $validator->first('message'));
    }

    public function testItRejectsOutOfListValue(): void
    {
        $validator = new Validator();

        $valid = $validator->validate(['priority' => 'urgent'], [
            'priority' => 'in:low,medium,high,critical',
        ]);

        self::assertFalse($valid);
        self::assertNotNull($validator->first('priority'));
    }

    public function testItRejectsNonInteger(): void
    {
        $validator = new Validator();

        $valid = $validator->validate(['age' => 'twenty'], [
            'age' => 'integer',
        ]);

        self::assertFalse($valid);
        self::assertNotNull($validator->first('age'));
    }

    public function testEmptyValueIsAllowedWhenNotRequired(): void
    {
        $validator = new Validator();

        $valid = $validator->validate(['link' => ''], [
            'link' => 'url|max:500',
        ]);

        self::assertTrue($valid);
    }

    public function testNullableSkipsRulesForEmptyValue(): void
    {
        $validator = new Validator();

        $valid = $validator->validate(['link' => ''], [
            'link' => 'nullable|url|min:10',
        ]);

        self::assertTrue($valid);
    }

    public function testAlphaAndAlphaNumRules(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['name' => 'Aaron'], ['name' => 'alpha']));
        self::assertFalse($validator->validate(['name' => 'Aaron1'], ['name' => 'alpha']));
        self::assertTrue($validator->validate(['slug' => 'release2'], ['slug' => 'alpha_num']));
        self::assertFalse($validator->validate(['slug' => 'release-2'], ['slug' => 'alpha_num']));
    }

    public function testRegexRule(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['code' => 'ABC-123'], ['code' => 'regex:/^[A-Z]{3}-\d{3}$/']));
        self::assertFalse($validator->validate(['code' => 'abc-123'], ['code' => 'regex:/^[A-Z]{3}-\d{3}$/']));
    }

    public function testDateRule(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['due' => '2026-08-15'], ['due' => 'date']));
        self::assertFalse($validator->validate(['due' => 'not-a-date'], ['due' => 'date']));
    }

    public function testBetweenRule(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['title' => 'Hello world'], ['title' => 'between:5,20']));
        self::assertFalse($validator->validate(['title' => 'Hi'], ['title' => 'between:5,20']));
    }

    public function testBooleanAndArrayRules(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['active' => '1'], ['active' => 'boolean']));
        self::assertFalse($validator->validate(['active' => 'maybe'], ['active' => 'boolean']));
        self::assertTrue($validator->validate(['tags' => ['a', 'b']], ['tags' => 'array']));
        self::assertFalse($validator->validate(['tags' => 'a,b'], ['tags' => 'array']));
    }

    public function testDistinctRule(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['ids' => [1, 2, 3]], ['ids' => 'array|distinct']));
        self::assertFalse($validator->validate(['ids' => [1, 2, 2]], ['ids' => 'array|distinct']));
    }

    public function testSameAndDifferentRules(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate([
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], [
            'password' => 'confirmed',
            'password_confirmation' => 'required',
        ]));

        self::assertFalse($validator->validate([
            'password' => 'secret123',
            'password_confirmation' => 'other456',
        ], [
            'password' => 'confirmed',
        ]));

        self::assertTrue($validator->validate(['start' => '2026-01-01', 'end' => '2026-01-02'], [
            'start' => 'date|different:end',
        ]));
        self::assertFalse($validator->validate(['start' => '2026-01-01', 'end' => '2026-01-01'], [
            'start' => 'different:end',
        ]));
    }

    public function testSameRuleAgainstAnotherField(): void
    {
        $validator = new Validator();

        self::assertTrue($validator->validate(['email' => 'a@b.com', 'email_again' => 'a@b.com'], [
            'email' => 'email|same:email_again',
        ]));
        self::assertFalse($validator->validate(['email' => 'a@b.com', 'email_again' => 'x@y.com'], [
            'email' => 'email|same:email_again',
        ]));
    }
}
