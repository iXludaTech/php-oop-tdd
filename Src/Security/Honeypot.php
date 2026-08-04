<?php

declare(strict_types=1);

namespace App\Security;

use App\Http\Request;

/**
 * A classic honeypot spam trap: a hidden form field that real users never
 * fill in. When the field is populated we can safely assume a bot submitted
 * the form and silently discard the payload.
 */
final class Honeypot
{
    public const FIELD = 'company_homepage';

    public function passes(Request $request): bool
    {
        $value = $request->post(self::FIELD);
        return $value === null || $value === '';
    }

    public function fieldName(): string
    {
        return self::FIELD;
    }

    public function render(string $wrapperClass = 'd-none'): string
    {
        $name = self::FIELD;
        $label = 'Company homepage';
        return sprintf(
            '<div class="%s" aria-hidden="true"><label for="%s">%s</label>'
            . '<input type="text" id="%s" name="%s" tabindex="-1" autocomplete="off" value=""></div>',
            e($wrapperClass),
            e($name),
            e($label),
            e($name),
            e($name)
        );
    }
}
