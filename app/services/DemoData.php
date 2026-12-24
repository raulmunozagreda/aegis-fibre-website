<?php
// The made-up data of the demo, and when it goes back to the start.

declare(strict_types=1);

final class DemoData
{
    public const SECONDS = 3600;
    // Per table. Anyone can write in the demo, and the host is small
    public const MAX_ROWS = 200;

    private const COMPANIES = ['Northline Fibre', 'Brightway Networks', 'Thames Duct Services', 'Harbour Telecom',
        'Elmstead Connect', 'Redbridge Cabling', 'Kestrel Broadband', 'Oakfield Utilities'];
    private const PEOPLE = ['Alex Carter', 'Sam Reed', 'Jordan Blake', 'Casey Morgan', 'Robin Ellis'];
    private const AREAS = ['Croydon', 'Camden', 'Lewisham', 'Ealing', 'Hackney', 'Bromley', 'Enfield'];
    private const SERVICES = ['ducts', 'cabling', 'installs', 'several'];
    private const TITLES = ['ducts' => 'TRR and duct survey', 'cabling' => 'Cabling and splicing',
        'installs' => 'Customer installations', 'several' => 'Full build'];
    private const PHASES = ['survey', 'trr', 'a55', 'cabling', 'splicing', 'installation'];

    // No cron on the host: the first visit after an hour does the restore.
    public static function restoreIfDue(): void
    {
        if (!isDemo()) {
            // So that switching the demo on again restores at once, and shows no real data
            if (is_file(configFile('demo-restored'))) {
                unlink(configFile('demo-restored'));
            }
            return;
        }
        $stamp = fopen(configFile('demo-restored'), 'c+');
        // Two visits at once: the second waits here and then finds it already done
        flock($stamp, LOCK_EX);
        try {
            if (time() - (int) stream_get_contents($stamp) >= self::SECONDS) {
                (new Demo())->replace(self::rows(time()));
                ftruncate($stamp, 0);
                rewind($stamp);
                fwrite($stamp, (string) time());
            }
        } finally {
            fclose($stamp);
        }
    }

    // True if the demo takes no more rows in that table. The real site has no such limit.
    public static function isFull(string $table): bool
    {
        return isDemo() && (new Demo())->count($table) >= self::MAX_ROWS;
    }

    // Dates hang from $now, so that the demo never looks old.
    public static function rows(int $now): array
    {
        $day = fn (int $days) => gmdate('Y-m-d', $now + $days * 86400);
        $moment = fn (int $hoursAgo) => gmdate('Y-m-d H:i:s', $now - $hoursAgo * 3600);
        $pick = fn (array $list, int $i) => $list[$i % count($list)];
        // 07700 900000 to 900999: numbers that Ofcom keeps for fiction
        $phone = fn (int $i) => sprintf('07700 900%03d', $i);
        $email = fn (string $company) => 'works@' . strtolower(str_replace(' ', '', $company)) . '.example.com';

        // The newest six a few hours apart, the rest further and further back: about ten months
        $age = fn (int $i) => $i <= 6 ? $i * 20 : $i * $i * 11;

        $rows = ['contact_requests' => [], 'clients' => [], 'jobs' => [], 'job_phases' => [], 'job_notes' => []];

        foreach (range(1, 26) as $i) {
            $company = $pick(self::COMPANIES, $i);
            $rows['contact_requests'][] = [
                'id' => $i, 'company' => $company, 'name' => $pick(self::PEOPLE, $i),
                'phone' => $phone($i), 'email' => $email($company), 'service' => $pick(self::SERVICES, $i),
                'message' => 'We need a team in ' . $pick(self::AREAS, $i) . ' next month. Are you available?',
                'language' => $i % 5 === 0 ? 'es' : 'en',
                'status' => $i <= 6 ? 'new' : ($i % 2 === 0 ? 'contacted' : 'closed'),
                'privacy_accepted_at' => $moment($age($i)), 'created_at' => $moment($age($i)),
            ];
        }

        foreach (self::COMPANIES as $i => $company) {
            $rows['clients'][] = [
                'id' => $i + 1, 'company' => $company, 'contact_name' => $pick(self::PEOPLE, $i),
                'phone' => $phone(100 + $i), 'email' => $email($company), 'created_at' => $moment(800 + $i),
            ];
        }

        foreach (range(1, 24) as $i) {
            $service = $pick(self::SERVICES, $i);
            $area = $pick(self::AREAS, $i * 3);
            $status = $pick(['planned', 'in_progress', 'in_progress', 'on_hold', 'done', 'cancelled'], $i);
            $phase = $status === 'planned' ? null : $pick(self::PHASES, $i);
            $start = $status === 'planned' ? $i : -$i * 4;
            $rows['jobs'][] = [
                'id' => $i, 'client_id' => ($i % count(self::COMPANIES)) + 1,
                // The older messages became jobs; the new ones are left to try the conversion
                'message_id' => $i <= 10 ? $i + 10 : null,
                'title' => self::TITLES[$service] . ", $area", 'service' => $service, 'area' => $area,
                'starts_on' => $day($start), 'ends_on' => $day($start + 14), 'status' => $status,
                'phase' => $phase, // A converted job is a little newer than its message
                'created_at' => $moment($i <= 10 ? $age($i + 10) - 5 : $i * 30),
            ];
            if ($phase !== null) {
                foreach (array_unique(['survey', $phase]) as $ticked) {
                    $rows['job_phases'][] = ['job_id' => $i, 'phase' => $ticked];
                }
                $rows['job_notes'][] = [
                    'job_id' => $i, 'body' => "Access agreed with the contractor. Team on site in $area.",
                    'created_at' => $moment($i * 10),
                ];
            }
        }

        return $rows;
    }
}
