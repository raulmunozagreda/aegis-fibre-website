<?php

declare(strict_types=1);

final class PageController extends Controller
{
    public function home(): void
    {
        $this->view('home', ['title' => t('home.title')]);
    }

    public function privacy(): void
    {
        $this->view('draft', ['title' => t('privacy.title')]);
    }

    public function legal(): void
    {
        $this->view('draft', ['title' => t('legal.title')]);
    }

    public function notFound(): void
    {
        $this->view('not-found', ['title' => t('not_found.title')], 404);
    }
}
