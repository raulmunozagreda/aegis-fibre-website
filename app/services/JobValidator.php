<?php
// Rules of a job written or changed in the panel.

declare(strict_types=1);

final class JobValidator
{
    private const TEXTS = ['client_id', 'title', 'service', 'area', 'starts_on', 'ends_on', 'status', 'phase'];

    // 'phases' is the list of ticked ones. Anything that is not one of the list is dropped.
    public static function clean(array $post): array
    {
        $data = [];
        foreach (self::TEXTS as $field) {
            $data[$field] = ContactValidator::text($post[$field] ?? '');
        }
        $ticked = is_array($post['phases'] ?? null) ? $post['phases'] : [];
        $data['phases'] = array_values(array_filter(PHASES, fn ($phase) => in_array($phase, $ticked, true)));
        return $data;
    }

    // $clients are the numbers of the clients that exist, or null when a new one is being made.
    public static function errors(array $data, ?array $clients): array
    {
        $errors = [];
        if ($clients !== null && !in_array(wholeNumber($data['client_id']), $clients, true)) {
            $errors['client_id'] = 'client_required';
        }
        if ($data['title'] === '') {
            $errors['title'] = 'title_required';
        } elseif (mb_strlen($data['title'], 'UTF-8') > 150) {
            $errors['title'] = 'title_long';
        }
        if (!in_array($data['service'], WORK_TYPES, true)) {
            $errors['service'] = 'service_required';
        }
        if (mb_strlen($data['area'], 'UTF-8') > 100) {
            $errors['area'] = 'area_long';
        }
        foreach (['starts_on', 'ends_on'] as $field) {
            if ($data[$field] !== '' && !self::isDate($data[$field])) {
                $errors[$field] = 'date_invalid';
            }
        }
        // Dates written year first can be compared as text
        if (!isset($errors['starts_on']) && !isset($errors['ends_on'])
            && $data['starts_on'] !== '' && $data['ends_on'] !== '' && $data['ends_on'] < $data['starts_on']) {
            $errors['ends_on'] = 'date_order';
        }
        if (!in_array($data['status'], JOB_STATUSES, true)) {
            $errors['status'] = 'status_required';
        }
        if ($data['phase'] !== '' && !in_array($data['phase'], $data['phases'], true)) {
            $errors['phase'] = 'phase_not_ticked';
        }
        return $errors;
    }

    // What an empty form starts with.
    public static function blank(): array
    {
        return array_fill_keys(self::TEXTS, '') + ['status' => 'planned', 'phases' => []];
    }

    // The year is limited so that a slip of the finger is noticed.
    private static function isDate(string $value): bool
    {
        return preg_match('/^(20[0-9]{2})-([0-9]{2})-([0-9]{2})$/D', $value, $part) === 1
            && checkdate((int) $part[2], (int) $part[3], (int) $part[1]);
    }
}
