<?php
// The three figures of the summary (spec 005). The page prints them as tables and the JSON gives
// them to the charts, so both always say the same.

declare(strict_types=1);

final class Summary
{
    public static function charts(): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $requests = new ContactRequest();

        $months = [];
        foreach (self::months($requests->countByMonth(self::firstMonth($now)->format('Y-m-d')), $now) as $month => $count) {
            $months[] = ['label' => substr($month, 5) . '/' . substr($month, 0, 4), 'value' => $count];
        }

        $found = (new Job())->countByStatus();
        $jobs = [];
        foreach (JOB_STATUSES as $status) {
            $jobs[] = ['label' => t("panel.job_status.$status"), 'value' => $found[$status] ?? 0];
        }

        $services = [];
        foreach ($requests->countByService() as $service => $count) {
            $services[] = ['label' => workName($service), 'value' => $count];
        }

        return [
            ['id' => 'months', 'title' => t('summary.months'), 'rows' => $months],
            ['id' => 'jobs', 'title' => t('summary.jobs'), 'rows' => $jobs],
            ['id' => 'services', 'title' => t('summary.services'), 'rows' => $services],
        ];
    }

    // The 12 months that end in this one, oldest first. GROUP BY only returns the months that
    // have something, so the others are filled in with zero here.
    public static function months(array $found, DateTimeImmutable $now): array
    {
        $months = [];
        $first = self::firstMonth($now);
        for ($i = 0; $i < 12; $i++) {
            $month = $first->modify("+$i months")->format('Y-m');
            $months[$month] = (int) ($found[$month] ?? 0);
        }
        return $months;
    }

    // From the 1st: taking months away from a 31st would skip some
    private static function firstMonth(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->modify('first day of this month')->setTime(0, 0)->modify('-11 months');
    }
}
