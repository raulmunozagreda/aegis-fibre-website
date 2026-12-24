<?php
// Jobs and clients, as far as they can be checked without a database. The rest is in jobs.php.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

// A job that passes every rule, with what each test changes.
function madeUpJob(array $changes = []): array
{
    return $changes + ['client_id' => '1', 'title' => 'Example duct run', 'service' => 'ducts', 'area' => '',
        'starts_on' => '', 'ends_on' => '', 'status' => 'planned', 'phase' => '', 'phases' => []];
}

// A view as the browser would get it, without its layout.
function renderView(string $view, array $data): string
{
    extract($data);
    ob_start();
    require dirname(__DIR__) . "/app/views/$view.php";
    return ob_get_clean();
}

return [
    '004 R2: title, client, service and status are required; area, dates and phase are not' => function () {
        same([], JobValidator::errors(madeUpJob(), [1]));
        $errors = JobValidator::errors(JobValidator::clean([]), [1]);
        same(['client_id', 'title', 'service', 'status'], array_keys($errors));
        same(['client_id'], array_keys(JobValidator::errors(madeUpJob(['client_id' => '2']), [1])), 'a client that does not exist:');
    },
    '004 R2: the end is not before the start, and dates are real' => function () {
        $errors = fn (string $start, string $end) => JobValidator::errors(madeUpJob(['starts_on' => $start, 'ends_on' => $end]), [1]);
        same([], $errors('2027-01-05', '2027-01-05'));
        same([], $errors('', '2027-01-05'));
        same(['ends_on' => 'date_order'], $errors('2027-01-05', '2027-01-04'));
        same(['starts_on' => 'date_invalid'], $errors('2027-02-30', '2027-03-01'));
        same(['ends_on' => 'date_invalid'], $errors('', '05/01/2027'));
    },
    '004 R2: the current phase is one of the ticked ones, and made-up phases are dropped' => function () {
        same(['survey', 'a55'], JobValidator::clean(['phases' => ['a55', 'nope', 'survey', ['x']]])['phases']);
        same([], JobValidator::clean(['phases' => 'survey'])['phases']);
        same([], JobValidator::errors(madeUpJob(['phase' => 'trr', 'phases' => ['trr']]), [1]));
        same(['phase' => 'phase_not_ticked'], JobValidator::errors(madeUpJob(['phase' => 'trr']), [1]));
    },
    '004 R3: only the company of a client is required' => function () {
        same(['company' => 'company_required'], ClientValidator::errors(ClientValidator::clean([])));
        same([], ClientValidator::errors(ClientValidator::clean(['company' => 'Example Ltd'])));
        $errors = ClientValidator::errors(ClientValidator::clean(['company' => 'Example Ltd', 'phone' => 'abc', 'email' => 'no']));
        same(['phone' => 'phone_chars', 'email' => 'email_invalid'], $errors);
    },
    '004 R4: the address cannot choose an order or a filter that is not in the list' => function () {
        $filters = JobFilters::fromQuery(['q' => ['x'], 'status' => 'done; DROP', 'phase' => ['trr'], 'service' => 'x', 'order' => '1 DESC']);
        same(['q' => '', 'status' => '', 'phase' => '', 'service' => '', 'order' => 'newest'], $filters);
        same([], JobFilters::toQuery($filters));
        $filters = JobFilters::fromQuery(['q' => ' rod ', 'status' => 'done', 'order' => 'title']);
        same(['q' => 'rod', 'status' => 'done', 'order' => 'title', 'p' => 3], JobFilters::toQuery($filters, 3));
    },
    '004 R4: searching for the word newest is kept too' => function () {
        same(['q' => 'newest'], JobFilters::toQuery(JobFilters::fromQuery(['q' => 'newest', 'order' => 'newest'])));
    },
    '004 R2: the forms with dates let the browser stop a half typed one, which it sends as empty' => function () {
        foreach (['job-form', 'convert'] as $view) {
            same(false, str_contains(file_get_contents(dirname(__DIR__) . "/app/views/pages/panel/$view.php"), 'novalidate'), "$view:");
        }
    },
    '004 R4: % and _ typed in the search are only characters' => function () {
        same('%50\\% of\\_it \\\\%', JobFilters::like('50% of_it \\'));
    },
    '004 R8: what was written by hand is shown as text' => function () {
        foreach (LANGUAGES as $lang) {
            lang($lang);
            $evil = '<script>x</script>';
            $job = ['id' => 1, 'title' => $evil, 'company' => $evil, 'service' => 'ducts', 'area' => $evil, 'starts_on' => '2027-01-05',
                'ends_on' => null, 'status' => 'planned', 'phase' => 'trr', 'client_id' => 1, 'message_id' => null];
            $html = renderView('pages/panel/job', ['job' => $job, 'phases' => ['trr'], 'note' => $evil, 'noteError' => null,
                'notes' => [['id' => 1, 'body' => $evil, 'created_at' => '2027-01-05 10:00:00']]]);
            same(false, str_contains($html, '<script>'), "$lang job:");
            same(true, str_contains($html, '05/01/2027'), "$lang date:");
            $filters = ['q' => $evil] + JobFilters::fromQuery([]);
            $html = renderView('pages/panel/jobs', ['jobs' => [$job], 'filters' => $filters, 'total' => 21, 'number' => 1, 'pages' => 2]);
            same(false, str_contains($html, '<script>'), "$lang list:");
            same(true, str_contains($html, 'p=2') && str_contains($html, 'q=%3Cscript'), "$lang: the search stays when changing page");
        }
        lang('en');
    },
    'every job status, phase and order has its texts' => function () {
        foreach (LANGUAGES as $lang) {
            lang($lang);
            array_map(fn ($name) => t("panel.job_status.$name"), JOB_STATUSES);
            array_map(fn ($name) => t("panel.phase.$name"), PHASES);
            array_map(fn ($name) => t("panel.order.$name"), JobFilters::ORDERS);
        }
        lang('en');
    },
];
