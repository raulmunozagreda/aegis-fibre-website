<?php
// Base of every page that only the owner sees. The check is here, and not in each page, so that
// a new page cannot forget it.

declare(strict_types=1);

abstract class OwnerController extends PrivateController
{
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
        // Never on a change, which the restore would wipe before it is made
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            DemoData::restoreIfDue();
        }
    }

    // What was looked for does not exist or has been deleted: back to its list.
    protected function gone(string $listPage, string $notice): never
    {
        $this->flash($notice);
        $this->redirect(url($listPage));
        exit;
    }

    // True if the form carried its token. Otherwise the next page says that it had expired.
    protected function tokenIsValid(): bool
    {
        if (csrfIsValid($_POST['csrf'] ?? null)) {
            return true;
        }
        $this->flash('panel.expired');
        return false;
    }
}
