<?php

declare(strict_types=1);

namespace App\Http;

class Validator
{
    private array $errors = [];

    /**
     * Validate $data against $rules.
     *
     * Rules are pipe separated, e.g.:
     *   'email' => 'required|email|max:254',
     *   'priority' => 'required|in:low,medium,high,critical'
     *
     * Supported rules: required, nullable, email, url, alpha, alpha_num,
     * regex:<pattern>, date, integer, numeric, boolean, array, distinct,
     * min:<n>, max:<n>, between:<min,max>, in:a,b,c, same:<field>,
     * different:<field>, confirmed.
     *
     * Returns true when the data is valid, false otherwise.
     */
    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $parsedRules = explode('|', $fieldRules);

            if ($this->isNullable($parsedRules) && $this->isEmpty($value)) {
                continue;
            }

            foreach ($parsedRules as $rule) {
                [$ruleName, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                $this->apply($field, $value, $ruleName, $parameter, $data);
            }
        }

        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    private function apply(string $field, mixed $value, string $rule, ?string $parameter, array $data = []): void
    {
        switch ($rule) {
            case 'required':
                if ($this->isEmpty($value)) {
                    $this->add($field, 'This field is required.');
                }
                break;

            case 'email':
                if (!$this->isEmpty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->add($field, 'Must be a valid email address.');
                }
                break;

            case 'url':
                if (!$this->isEmpty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->add($field, 'Must be a valid URL.');
                }
                break;

            case 'alpha':
                if (!$this->isEmpty($value) && preg_match('/^[A-Za-z]+$/', (string) $value) !== 1) {
                    $this->add($field, 'Must only contain letters.');
                }
                break;

            case 'alpha_num':
                if (!$this->isEmpty($value) && preg_match('/^[A-Za-z0-9]+$/', (string) $value) !== 1) {
                    $this->add($field, 'Must only contain letters and numbers.');
                }
                break;

            case 'regex':
                if (!$this->isEmpty($value) && $parameter !== null && preg_match((string) $parameter, (string) $value) !== 1) {
                    $this->add($field, 'The format is invalid.');
                }
                break;

            case 'date':
                if (!$this->isEmpty($value) && strtotime((string) $value) === false) {
                    $this->add($field, 'Must be a valid date.');
                }
                break;

            case 'min':
                if (!$this->isEmpty($value) && mb_strlen((string) $value) < (int) $parameter) {
                    $this->add($field, sprintf('Must be at least %s characters.', $parameter));
                }
                break;

            case 'max':
                if (!$this->isEmpty($value) && mb_strlen((string) $value) > (int) $parameter) {
                    $this->add($field, sprintf('Must be at most %s characters.', $parameter));
                }
                break;

            case 'between':
                if (!$this->isEmpty($value)) {
                    [$min, $max] = array_pad(explode(',', (string) $parameter, 2), 2, null);
                    $length = mb_strlen((string) $value);
                    if ($min !== null && $max !== null && ($length < (int) $min || $length > (int) $max)) {
                        $this->add($field, sprintf('Must be between %s and %s characters.', $min, $max));
                    }
                }
                break;

            case 'integer':
            case 'int':
                if (!$this->isEmpty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->add($field, 'Must be an integer.');
                }
                break;

            case 'numeric':
                if (!$this->isEmpty($value) && !is_numeric($value)) {
                    $this->add($field, 'Must be a number.');
                }
                break;

            case 'boolean':
                if (!$this->isEmpty($value) && !in_array($value, [true, false, 1, 0, '1', '0', 'true', 'false'], true)) {
                    $this->add($field, 'Must be a boolean.');
                }
                break;

            case 'array':
                if (!$this->isEmpty($value) && !is_array($value)) {
                    $this->add($field, 'Must be an array.');
                }
                break;

            case 'distinct':
                if (is_array($value) && count(array_unique($value)) !== count($value)) {
                    $this->add($field, 'Values must not repeat.');
                }
                break;

            case 'in':
                $allowed = array_map('trim', explode(',', (string) $parameter));
                if (!$this->isEmpty($value) && !in_array($value, $allowed, true)) {
                    $this->add($field, 'The selected value is not valid.');
                }
                break;

            case 'same':
                if (!$this->isEmpty($value) && !array_key_exists((string) $parameter, $data)) {
                    $this->add($field, 'The comparison field is missing.');
                } elseif (!$this->isEmpty($value) && (string) $value !== (string) ($data[$parameter] ?? null)) {
                    $this->add($field, 'Values do not match.');
                }
                break;

            case 'different':
                if (!$this->isEmpty($value) && array_key_exists((string) $parameter, $data)
                    && (string) $value === (string) ($data[$parameter] ?? null)) {
                    $this->add($field, 'Values must be different.');
                }
                break;

            case 'confirmed':
                $confirmation = $field . '_confirmation';
                if (!$this->isEmpty($value) && (string) $value !== (string) ($data[$confirmation] ?? null)) {
                    $this->add($field, 'The confirmation does not match.');
                }
                break;
        }
    }

    private function isNullable(array $rules): bool
    {
        return in_array('nullable', $rules, true);
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || (is_array($value) && count($value) === 0);
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
