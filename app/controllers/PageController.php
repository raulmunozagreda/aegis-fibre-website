<?php

declare(strict_types=1);

final class PageController extends Controller
{
    public function home(): void
    {
        // Comes from the buttons of each service. Anything not on the list is ignored.
        $service = $_GET['service'] ?? null;
        $this->view('home', [
            'title' => t('home.title'),
            'values' => ContactValidator::clean(['service' => in_array($service, WORK_TYPES, true) ? $service : '']),
            'errors' => [],
            'notice' => null,
        ]);
    }

    // After an error the address bar shows the URL of the form. Opening it again leads here.
    public function backToForm(): void
    {
        $this->redirect(url('home') . '#form');
    }

    public function thanks(): void
    {
        $this->view('thanks', ['title' => t('thanks.title')]);
    }

    public function privacy(): void
    {
        $this->view('privacy', ['title' => t('privacy.title')]);
    }

    public function legal(): void
    {
        $this->view('legal', ['title' => t('legal.title')]);
    }

    public function notFound(): void
    {
        $this->view('not-found', ['title' => t('not_found.title')], 404);
    }
}
