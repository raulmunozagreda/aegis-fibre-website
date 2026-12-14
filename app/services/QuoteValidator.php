<?php
// Rules of the quote form. public/js/validation.js repeats them for the live messages:
// tests/form-cases.json is run against both, so they cannot drift apart.

declare(strict_types=1);

final class QuoteValidator
{
    public const FIELDS = ['name', 'phone', 'email', 'service', 'location', 'message', 'privacy'];

    private const MAX_LENGTH = ['name' => 100, 'phone' => 20, 'email' => 255, 'location' => 100, 'message' => 1000];
    private const REQUIRED = ['name', 'phone', 'service', 'location', 'privacy'];

    // Keeps only the known fields, as trimmed text. A field sent as a list becomes ''.
    public static function clean(array $post): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $value = $post[$field] ?? '';
            $value = is_string($value) ? mb_scrub($value, 'UTF-8') : '';
            // Browsers send line breaks as two characters, but count them as one
            $value = str_replace("\r\n", "\n", $value);
            $data[$field] = preg_replace('/^[\t\n\x0B\f\r\x{FEFF}\p{Z}]+|[\t\n\x0B\f\r\x{FEFF}\p{Z}]+$/Du', '', $value);
        }
        return $data;
    }

    // ['phone' => 'phone_short', ...]. Empty when everything is fine.
    public static function errors(array $data): array
    {
        $errors = [];
        foreach (self::FIELDS as $field) {
            $error = self::errorFor($field, $data[$field]);
            if ($error !== null) {
                $errors[$field] = $error;
            }
        }
        return $errors;
    }

    public static function errorFor(string $field, string $value): ?string
    {
        if ($value === '') {
            return in_array($field, self::REQUIRED, true) ? "{$field}_required" : null;
        }
        if (isset(self::MAX_LENGTH[$field]) && mb_strlen($value, 'UTF-8') > self::MAX_LENGTH[$field]) {
            return "{$field}_long";
        }
        return match ($field) {
            'phone' => self::phoneError($value),
            'email' => preg_match('/^[^\s@]+@([^\s@.]+\.)+[^\s@.]{2,}$/Du', $value) ? null : 'email_invalid',
            'service' => in_array($value, SERVICES, true) ? null : 'service_required',
            'privacy' => $value === '1' ? null : 'privacy_required',
            default => null,
        };
    }

    private static function phoneError(string $value): ?string
    {
        if (!preg_match('/^\+?[0-9 ().-]*$/D', $value)) {
            return 'phone_chars';
        }
        return strlen(preg_replace('/[^0-9]/', '', $value)) < 9 ? 'phone_short' : null;
    }
}
