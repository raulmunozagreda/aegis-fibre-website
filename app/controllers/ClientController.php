<?php

declare(strict_types=1);

final class ClientController extends OwnerController
{
    public function list(): void
    {
        $this->view('panel/clients', ['title' => t('panel.clients'), 'clients' => (new Client())->all()]);
    }

    public function show(): void
    {
        $client = $this->find($_GET['id'] ?? null);
        $this->view('panel/client', [
            'title' => $client['company'],
            'client' => $client,
            'jobs' => (new Job())->ofClient($client['id']),
            'query' => ['id' => $client['id']],
        ]);
    }

    public function form(): void
    {
        $this->showForm(null, array_fill_keys(ClientValidator::FIELDS, ''));
    }

    public function create(): void
    {
        $data = ClientValidator::clean($_POST);
        $valid = $this->tokenIsValid();
        $errors = ClientValidator::errors($data);
        if (!$valid || $errors !== []) {
            $this->showForm(null, $data, $errors, $valid ? 422 : 403);
            return;
        }
        if (DemoData::isFull('clients')) {
            $this->flash('demo.full');
            $this->showForm(null, $data, [], 429);
            return;
        }
        $id = (new Client())->create($data);
        $this->flash('panel.client_saved');
        $this->redirect(pageUrl('panel_client', ['id' => $id]));
    }

    public function edit(): void
    {
        $client = $this->find($_GET['id'] ?? null);
        $this->showForm($client['id'], array_map(fn ($value) => (string) $value, $client));
    }

    public function update(): void
    {
        $client = $this->find($_POST['id'] ?? null);
        $data = ClientValidator::clean($_POST);
        $valid = $this->tokenIsValid();
        $errors = ClientValidator::errors($data);
        if (!$valid || $errors !== []) {
            $this->showForm($client['id'], $data, $errors, $valid ? 422 : 403);
            return;
        }
        (new Client())->update($client['id'], $data);
        $this->flash('panel.client_saved');
        $this->redirect(pageUrl('panel_client', ['id' => $client['id']]));
    }

    // Only asks. Opening a link must never delete anything.
    public function confirmDelete(): void
    {
        $client = $this->find($_GET['id'] ?? null);
        $this->view('panel/confirm', [
            'title' => t('panel.client_delete_title'),
            'what' => $client['company'],
            'text' => t('panel.delete_text'),
            'action' => url('panel_client_remove'),
            'fields' => ['id' => $client['id']],
            'cancel' => pageUrl('panel_client', ['id' => $client['id']]),
            'query' => ['id' => $client['id']],
        ]);
    }

    public function delete(): void
    {
        $client = $this->find($_POST['id'] ?? null);
        $back = pageUrl('panel_client', ['id' => $client['id']]);
        if (!$this->tokenIsValid()) {
            $this->redirect($back);
        } elseif (!(new Client())->delete($client['id'])) {
            $this->flash('panel.client_has_jobs');
            $this->redirect($back);
        } else {
            $this->flash('panel.client_deleted');
            $this->redirect(url('panel_clients'));
        }
    }

    // $id null is a new client.
    private function showForm(?int $id, array $values, array $errors = [], int $status = 200): void
    {
        // The language switch cannot lead to a POST address
        $this->page = $id === null ? 'panel_client_new' : 'panel_client_edit';
        $data = [
            'title' => t($id === null ? 'panel.client_new' : 'panel.client_edit'),
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'query' => $id === null ? [] : ['id' => $id],
        ];
        // An expired form leaves its notice for this same page
        $this->view('panel/client-form', $data, $status);
    }

    private function find(mixed $id): array
    {
        return (new Client())->find(wholeNumber($id)) ?? $this->gone('panel_clients', 'panel.client_not_found');
    }
}
