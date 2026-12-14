<?php

declare(strict_types=1);

final class LoginController extends PrivateController
{
    public function form(): void
    {
        if (Auth::isLoggedIn(Auth::passwordHash(), time())) {
            $this->redirect(url('panel'));
            return;
        }
        $this->showForm($_SESSION['flash'] ?? null, 200);
    }

    public function enter(): void
    {
        if (!csrfIsValid($_POST['csrf'] ?? null)) {
            $this->showForm('panel.expired', 403);
            return;
        }
        $password = $_POST['password'] ?? '';
        $error = Auth::logIn(is_string($password) ? $password : '', $_SERVER['REMOTE_ADDR']);
        if ($error !== null) {
            $this->showForm($error, $error === 'panel.blocked' ? 429 : 422);
            return;
        }
        $this->redirect(url('panel'));
    }

    public function leave(): void
    {
        if (csrfIsValid($_POST['csrf'] ?? null)) {
            Auth::logOut();
            $this->flash('panel.logged_out');
        }
        $this->redirect(url('panel_login'));
    }

    private function showForm(?string $notice, int $status): void
    {
        $this->page = 'panel_login'; // the language switch cannot lead to a POST address
        $this->view('panel/login', ['title' => t('panel.log_in'), 'notice' => $notice], $status);
    }
}
