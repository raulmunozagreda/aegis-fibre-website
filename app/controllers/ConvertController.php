<?php

declare(strict_types=1);

final class ConvertController extends OwnerController
{
    public function form(): void
    {
        $message = $this->find($_GET['id'] ?? null);
        $this->leaveIfConverted($message['id']);

        $job = ['title' => mb_substr("{$message['company']} · " . workName($message['service']), 0, 150, 'UTF-8'),
            'service' => $message['service']] + JobValidator::blank();
        $client = ['company' => $message['company'], 'contact_name' => $message['name'],
            'phone' => $message['phone'], 'email' => $message['email']];
        $this->showForm($message, 'new', $job, $client);
    }

    public function save(): void
    {
        $message = $this->find($_POST['id'] ?? null);
        $this->leaveIfConverted($message['id']);

        $mode = ($_POST['client_mode'] ?? null) === 'existing' ? 'existing' : 'new';
        $job = JobValidator::clean($_POST);
        $client = ClientValidator::clean($_POST);
        $valid = $this->tokenIsValid();

        $ids = array_column((new Client())->all(), 'id');
        $errors = JobValidator::errors($job, $mode === 'existing' ? $ids : null);
        // The data of the message were already accepted by the form: only the company can be
        // missing here. Phone and email are checked again in case the owner changed them.
        if ($mode === 'new') {
            $errors += ClientValidator::errors($client);
            // Chosen in the list but not marked above: making a new client could repeat one
            if ($job['client_id'] !== '') {
                $errors['client_id'] = 'client_which';
            }
        }
        if (!$valid || $errors !== []) {
            $this->showForm($message, $mode, $job, $client, $errors, $valid ? 422 : 403);
            return;
        }

        if (DemoData::isFull('jobs') || ($mode === 'new' && DemoData::isFull('clients'))) {
            $this->flash('demo.full');
            $this->showForm($message, $mode, $job, $client, [], 429);
            return;
        }

        $result = ConvertMessage::run($message['id'], $mode === 'existing' ? (int) $job['client_id'] : null, $client, $job);
        if ($result === null) {
            $this->gone('panel', 'panel.not_found');
        }
        [$id, $made] = $result;
        $this->flash($made ? 'panel.converted' : 'panel.already_converted');
        $this->redirect(pageUrl('panel_job', ['id' => $id]));
    }

    private function showForm(array $message, string $mode, array $job, array $client, array $errors = [], int $status = 200): void
    {
        $this->page = 'panel_convert'; // the language switch cannot lead to a POST address
        $this->view('panel/convert', [
            'title' => t('panel.convert'),
            'message' => $message,
            'mode' => $mode,
            'job' => $job,
            'client' => $client,
            'errors' => $errors,
            'clients' => array_column((new Client())->all(), 'company', 'id'),
            'query' => ['id' => $message['id']],
        ], $status);
    }

    private function leaveIfConverted(int $messageId): void
    {
        $id = (new Job())->idFromMessage($messageId);
        if ($id !== null) {
            $this->flash('panel.already_converted');
            $this->redirect(pageUrl('panel_job', ['id' => $id]));
            exit;
        }
    }

    private function find(mixed $id): array
    {
        return (new ContactRequest())->find(wholeNumber($id)) ?? $this->gone('panel', 'panel.not_found');
    }
}
