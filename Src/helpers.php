<?php

declare(strict_types=1);

use App\Helpers\Env;

if (!function_exists('e')) {
    /**
     * Escape a value for safe HTML output (XSS protection).
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('env')) {
    /**
     * Retrieve an environment variable with an optional fallback default.
     */
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('selected')) {
    /**
     * Emit the HTML `selected` attribute for a <select> option.
     */
    function selected(mixed $current, mixed $value): string
    {
        return (string) $current === (string) $value ? 'selected' : '';
    }
}

if (!function_exists('checked')) {
    /**
     * Emit the HTML `checked` attribute for a checkbox / radio.
     */
    function checked(mixed $current, mixed $value): string
    {
        return (string) $current === (string) $value ? 'checked' : '';
    }
}
