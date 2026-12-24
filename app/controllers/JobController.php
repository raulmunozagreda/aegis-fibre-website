<?php

declare(strict_types=1);

final class JobController extends OwnerController
{
    private const PER_PAGE = 20;
    private const NOTE_LENGTH = 2000;

    public function list(): void
    {
        $filters = JobFilters::fromQuery($_GET);
        $jobs = new Job();
        $total = $jobs->count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $number = min($pages, max(1, wholeNumber($_GET['p'] ?? null)));

        $this->view('panel/jobs', [
            'title' => t('panel.jobs'),
            'jobs' => $jobs->search($filters, self::PER_PAGE, ($number - 1) * self::PER_PAGE),
            'filters' => $filters,
            'total' => $total,
            'number' => $number,
            'pages' => $pages,
            'query' => JobFilters::toQuery($filters, $number),
        ]);
    }

    public function show(): void
    {
        $this->showJob($this->find($_GET['id'] ?? null));
    }

    public function form(): void
    {
        $values = JobValidator::blank();
        $client = wholeNumber($_GET['client'] ?? null);
        $values['client_id'] = $client > 0 ? (string) $client : '';
        $this->showForm(null, $values);
    }

    public function create(): void
    {
        [$data, $errors, $status] = $this->read();
        if ($status !== 200) {
            $this->showForm(null, $data, $errors, $status);
            return;
        }
        if (DemoData::isFull('jobs')) {
            $this->flash('demo.full');
            $this->showForm(null, $data, [], 429);
            return;
        }
        $id = (new Job())->create($data);
        $this->flash('panel.job_saved');
        $this->redirect(pageUrl('panel_job', ['id' => $id]));
    }

    public function edit(): void
    {
        $job = $this->find($_GET['id'] ?? null);
        $values = array_map(fn ($value) => (string) $value, $job);
        $values['phases'] = (new Job())->phases($job['id']);
        $this->showForm($job['id'], $values);
    }

    public function update(): void
    {
        $job = $this->find($_POST['id'] ?? null);
        [$data, $errors, $status] = $this->read();
        if ($status !== 200) {
            $this->showForm($job['id'], $data, $errors, $status);
            return;
        }
        (new Job())->update($job['id'], $data);
        $this->flash('panel.job_saved');
        $this->redirect(pageUrl('panel_job', ['id' => $job['id']]));
    }

    // Only asks. Opening a link must never delete anything.
    public function confirmDelete(): void
    {
        $job = $this->find($_GET['id'] ?? null);
        $this->view('panel/confirm', [
            'title' => t('panel.job_delete_title'),
            'what' => "{$job['title']} · {$job['company']}",
            'text' => t('panel.job_delete_text'),
            'action' => url('panel_job_remove'),
            'fields' => ['id' => $job['id']],
            'cancel' => pageUrl('panel_job', ['id' => $job['id']]),
            'query' => ['id' => $job['id']],
        ]);
    }

    public function delete(): void
    {
        $job = $this->find($_POST['id'] ?? null);
        if (!$this->tokenIsValid()) {
            $this->redirect(pageUrl('panel_job', ['id' => $job['id']]));
            return;
        }
        (new Job())->delete($job['id']);
        $this->flash('panel.job_deleted');
        $this->redirect(url('panel_jobs'));
    }

    public function addNote(): void
    {
        $job = $this->find($_POST['id'] ?? null);
        $body = ContactValidator::text($_POST['note'] ?? '');
        $valid = $this->tokenIsValid();
        $error = $body === '' ? 'note_required' : (mb_strlen($body, 'UTF-8') > self::NOTE_LENGTH ? 'note_long' : null);
        if (!$valid || $error !== null) {
            $this->showJob($job, $body, $error, $valid ? 422 : 403);
            return;
        }
        if (DemoData::isFull('job_notes')) {
            $this->flash('demo.full');
            $this->showJob($job, $body, null, 429);
            return;
        }
        (new JobNote())->add($job['id'], $body);
        $this->flash('panel.note_saved');
        $this->redirect(pageUrl('panel_job', ['id' => $job['id']]));
    }

    public function confirmDeleteNote(): void
    {
        $note = $this->findNote($_GET['id'] ?? null);
        $this->view('panel/confirm', [
            'title' => t('panel.note_delete_title'),
            'what' => mb_strimwidth($note['body'], 0, 120, '…', 'UTF-8'),
            'text' => t('panel.delete_text'),
            'action' => url('panel_note_remove'),
            'fields' => ['id' => $note['id']],
            'cancel' => pageUrl('panel_job', ['id' => $note['job_id']]),
            'query' => ['id' => $note['id']],
        ]);
    }

    public function deleteNote(): void
    {
        $note = $this->findNote($_POST['id'] ?? null);
        if ($this->tokenIsValid()) {
            (new JobNote())->delete($note['id']);
            $this->flash('panel.note_deleted');
        }
        $this->redirect(pageUrl('panel_job', ['id' => $note['job_id']]));
    }

    // What the form sent, what is wrong with it, and the status of the answer: 200 if it can be saved.
    private function read(): array
    {
        $data = JobValidator::clean($_POST);
        $valid = $this->tokenIsValid();
        $errors = JobValidator::errors($data, array_column((new Client())->all(), 'id'));
        return [$data, $errors, !$valid ? 403 : ($errors !== [] ? 422 : 200)];
    }

    private function showJob(array $job, string $note = '', ?string $noteError = null, int $status = 200): void
    {
        $this->page = 'panel_job'; // the language switch cannot lead to a POST address
        $this->view('panel/job', [
            'title' => $job['title'],
            'job' => $job,
            'phases' => (new Job())->phases($job['id']),
            'notes' => (new JobNote())->ofJob($job['id']),
            'note' => $note,
            'noteError' => $noteError,
            'query' => ['id' => $job['id']],
        ], $status);
    }

    // $id null is a new job.
    private function showForm(?int $id, array $values, array $errors = [], int $status = 200): void
    {
        $this->page = $id === null ? 'panel_job_new' : 'panel_job_edit';
        $this->view('panel/job-form', [
            'title' => t($id === null ? 'panel.job_new' : 'panel.job_edit'),
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'clients' => array_column((new Client())->all(), 'company', 'id'),
            'query' => $id === null ? [] : ['id' => $id],
        ], $status);
    }

    private function find(mixed $id): array
    {
        return (new Job())->find(wholeNumber($id)) ?? $this->gone('panel_jobs', 'panel.job_not_found');
    }

    private function findNote(mixed $id): array
    {
        return (new JobNote())->find(wholeNumber($id)) ?? $this->gone('panel_jobs', 'panel.note_not_found');
    }
}
