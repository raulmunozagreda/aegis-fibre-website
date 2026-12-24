<?php
// Rules of a client written or changed by hand in the panel.

declare(strict_types=1);

final class ClientValidator
{
    public const FIELDS = ['company', 'contact_name', 'phone', 'email'];

    public static function clean(array $post): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $data[$field] = ContactValidator::text($post[$field] ?? '');
        }
        return $data;
    }

    // ['company' => 'company_required', ...]. Only the company is required. A phone or an email,
    // if written, has to be right: the rules are those of the contact form.
    public static function errors(array $data): array
    {
        $errors = [];
        foreach (['company', 'phone', 'email'] as $field) {
            if ($field !== 'company' && $data[$field] === '') {
                continue;
            }
            $error = ContactValidator::errorFor($field, $data[$field]);
            if ($error !== null) {
                $errors[$field] = $error;
            }
        }
        if (mb_strlen($data['contact_name'], 'UTF-8') > 100) {
            $errors['contact_name'] = 'name_long';
        }
        return $errors;
    }
}
