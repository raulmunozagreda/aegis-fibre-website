<?php

declare(strict_types=1);

final class ContactController extends Controller
{
    public function send(): void
    {
        // People cannot see this field: whoever fills it in is a bot. It is told that
        // everything went well so that it does not try again another way.
        if (($_POST['website'] ?? '') !== '') {
            $this->redirect(url('thanks'));
            return;
        }

        $data = ContactValidator::clean($_POST);

        // PHP throws away the whole form when it is bigger than post_max_size
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->showForm($data, [], 'form.too_big', 413);
            return;
        }

        if (!csrfIsValid($_POST['csrf'] ?? null)) {
            $this->showForm($data, [], 'form.expired', 403);
            return;
        }

        $errors = ContactValidator::errors($data);
        if ($errors !== []) {
            $this->showForm($data, $errors, 'form.has_errors', 422);
            return;
        }

        // Only now: a form with mistakes is not a message and does not use up the limit
        if (!FormLimit::allow($_SERVER['REMOTE_ADDR'])) {
            $this->showForm($data, [], 'form.too_many', 429);
            return;
        }

        try {
            // Before saving: a restore that was due would otherwise wipe this message right after
            DemoData::restoreIfDue();
            if (DemoData::isFull('contact_requests')) {
                $this->showForm($data, [], 'demo.full', 429);
                return;
            }
            $id = (new ContactRequest())->save($data, lang());
        } catch (Throwable $error) {
            // The class says what failed. The message could carry customer data.
            error_log('Contact request not saved: ' . $error::class . ' ' . $error->getCode());
            $this->showForm($data, [], 'form.not_saved', 503);
            return;
        }

        // Stored first: whatever happens with the email, the message is in the panel
        if (!isDemo()) {
            Notice::send($id, $data['company'], $data['service']);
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
