<?php

declare(strict_types=1);

final class QuoteController extends Controller
{
    public function send(): void
    {
        // People cannot see this field: whoever fills it in is a bot. It is told that
        // everything went well so that it does not try again another way.
        if (($_POST['website'] ?? '') !== '') {
            $this->redirect(url('thanks'));
            return;
        }

        $data = QuoteValidator::clean($_POST);

        if (!csrfIsValid($_POST['csrf'] ?? null)) {
            $this->showForm($data, [], 'form.expired', 403);
            return;
        }

        $errors = QuoteValidator::errors($data);
        if ($errors !== []) {
            $this->showForm($data, $errors, 'form.has_errors', 422);
            return;
        }

        try {
            (new QuoteRequest())->save($data, lang());
        } catch (Throwable $error) {
            // The class says what failed. The message could carry customer data.
            error_log('Quote request not saved: ' . $error::class . ' ' . $error->getCode());
            $this->showForm($data, [], 'form.not_saved', 503);
            return;
        }

        $this->redirect(url('thanks'));
    }

    private function showForm(array $values, array $errors, string $notice, int $status): void
    {
        $this->page = 'home'; // the language switch cannot lead to a POST address
        $this->view('home', [
            'title' => t('home.title'),
            'values' => $values,
            'errors' => $errors,
            'notice' => $notice,
        ], $status);
    }
}
