<?php
// Rules of the contact form. public/js/validation.js repeats them for the live messages:
// tests/form-cases.json is run against both, so they cannot drift apart.

declare(strict_types=1);

final class ContactValidator
{
    public const FIELDS = ['company', 'name', 'phone', 'email', 'service', 'message', 'privacy'];

    private const MAX_LENGTH = ['company' => 100, 'name' => 100, 'phone' => 20, 'email' => 255, 'message' => 1000];
    private const REQUIRED = ['company', 'name', 'phone', 'email', 'service', 'privacy'];

    // Keeps only the known fields, as trimmed text. A field sent as a list becomes ''.
    public static function clean(array $post): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $data[$field] = self::text($post[$field] ?? '');
        }
        return $data;
    }

    // What was typed in one field, as trimmed text. The panel forms use it too.
    public static function text(mixed $value): string
    {
        $value = is_string($value) ? mb_scrub($value, 'UTF-8') : '';
        // Browsers send line breaks as two characters, but count them as one
        $value = str_replace("\r\n", "\n", $value);
        // ++ never gives back what it has taken, and (?<!...) only starts at the first space
        // of a run. Without them a long run of spaces takes too long, or returns null.
        return preg_replace('/^[\t\n\x0B\f\r\x{FEFF}\p{Z}]++|(?<![\t\n\x0B\f\r\x{FEFF}\p{Z}])[\t\n\x0B\f\r\x{FEFF}\p{Z}]++$/Du', '', $value);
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

    // Patterns list the characters they accept. \s and the like mean different things in JS.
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
            'email' => preg_match('/^[!-?A-~]+@([A-Za-z0-9-]+\.)+[A-Za-z0-9-]{2,}$/D', $value) ? null : 'email_invalid',
            'service' => in_array($value, WORK_TYPES, true) ? null : 'service_required',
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
