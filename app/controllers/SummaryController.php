<?php

declare(strict_types=1);

final class SummaryController extends OwnerController
{
    public function show(): void
    {
        $this->view('panel/summary', [
            'title' => t('summary.title'),
            'charts' => Summary::charts(),
        ]);
    }
}
