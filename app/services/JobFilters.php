<?php
// Search, filters, order and page number of the list of jobs, read from the address.

declare(strict_types=1);

final class JobFilters
{
    public const ORDERS = ['newest', 'start', 'title', 'client'];

    // Whatever is not one of the lists is ignored, so the address never writes SQL.
    public static function fromQuery(array $query): array
    {
        $one = fn (string $name, array $list) => in_array($query[$name] ?? null, $list, true) ? $query[$name] : '';
        return [
            'q' => mb_substr(ContactValidator::text($query['q'] ?? ''), 0, 100, 'UTF-8'),
            'status' => $one('status', JOB_STATUSES),
            'phase' => $one('phase', PHASES),
            'service' => $one('service', WORK_TYPES),
            'order' => $one('order', self::ORDERS) ?: 'newest',
        ];
    }

    // Only what differs from the start, to write short addresses.
    public static function toQuery(array $filters, int $number = 1): array
    {
        $query = array_filter($filters, fn ($value) => $value !== '');
        if (($query['order'] ?? null) === 'newest') {
            unset($query['order']);
        }
        return $number > 1 ? $query + ['p' => $number] : $query;
    }

    // % and _ mean "anything" to LIKE. Typed by the owner, they are only characters.
    public static function like(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
