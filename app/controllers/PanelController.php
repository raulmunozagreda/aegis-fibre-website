<?php

declare(strict_types=1);

final class PanelController extends PrivateController
{
    private const PER_PAGE = 20;

    // The check is here, and not in each page, so that a new page cannot forget it.
    public function __construct(string $page)
    {
        parent::__construct($page);
        if (!Auth::isLoggedIn(Auth::passwordHash(), time())) {
            // The link of the email notice: the login remembers which message it was, as a number
            // only, so that no address can send the owner somewhere else
            $id = $page === 'panel_message' ? wholeNumber($_GET['id'] ?? null) : 0;
            $this->redirect(pageUrl('panel_login', $id > 0 ? ['id' => $id] : []));
            exit;
        }
    }

    public function list(): void
    {
        $requests = new ContactRequest();
        $counts = $requests->countByStatus();

        // Anything that is not a status shows them all
        $status = $_GET['status'] ?? null;
        $status = in_array($status, STATUSES, true) ? $status : null;

        $total = $status === null ? array_sum($counts) : $counts[$status];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $number = min($pages, max(1, wholeNumber($_GET['p'] ?? null)));

        $this->view('panel/list', [
            'title' => t('panel.messages'),
            'messages' => $requests->page($status, self::PER_PAGE, ($number - 1) * self::PER_PAGE),
            'counts' => $counts,
            'status' => $status,
            'number' => $number,
            'pages' => $pages,
            'query' => array_filter(['status' => $status, 'p' => $number > 1 ? $number : null]),
        ]);
    }

    public function message(): void
    {
        $message = $this->find($_GET['id'] ?? null);
        $this->view('panel/message', [
            'title' => $message['company'],
            'message' => $message,
            'query' => ['id' => $message['id']],
        ]);
    }

    public function status(): void
    {
        $message = $this->find($_POST['id'] ?? null);
        $status = $_POST['status'] ?? null;
        if (!csrfIsValid($_POST['csrf'] ?? null)) {
            $this->flash('panel.expired');
        } elseif (in_array($status, STATUSES, true)) {
            (new ContactRequest())->setStatus($message['id'], $status);
            $this->flash('panel.status_saved');
        }
        $this->redirect(pageUrl('panel_message', ['id' => $message['id']]));
    }

    // Only asks. Opening a link must never delete anything.
    public function confirmDelete(): void
    {
        $message = $this->find($_GET['id'] ?? null);
        $this->view('panel/delete', [
            'title' => t('panel.delete_title'),
            'message' => $message,
            'query' => ['id' => $message['id']],
        ]);
    }

    public function delete(): void
    {
        $message = $this->find($_POST['id'] ?? null);
        if (!csrfIsValid($_POST['csrf'] ?? null)) {
            $this->flash('panel.expired');
            $this->redirect(pageUrl('panel_delete', ['id' => $message['id']]));
            return;
        }
        (new ContactRequest())->delete($message['id']);
        $this->flash('panel.deleted');
        $this->redirect(url('panel'));
    }

    // The message, or back to the list if it does not exist or has been deleted.
    private function find(mixed $id): array
    {
        $message = (new ContactRequest())->find(wholeNumber($id));
        if ($message === null) {
            $this->flash('panel.not_found');
            $this->redirect(url('panel'));
            exit;
        }
        return $message;
    }
}
