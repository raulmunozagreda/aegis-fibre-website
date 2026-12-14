<?php
// Base of the login and the panel: what every private page needs before showing anything.

declare(strict_types=1);

abstract class PrivateController extends Controller
{
    protected string $layout = 'panel-layout';

    public function __construct(string $page)
    {
        parent::__construct($page);

        // PHP's own server, the one used on the user's computer, has no HTTPS
        if (PHP_SAPI !== 'cli-server' && !isHttps($_SERVER)) {
            $this->redirect('https://' . parse_url(company('site_url'), PHP_URL_HOST) . url('panel'));
            exit;
        }

        header('Cache-Control: no-store'); // the Back button shows nothing after logging out
        header('X-Robots-Tag: noindex, nofollow');

        // Whatever fails in any private page ends here, without technical details
        set_exception_handler(function (Throwable $error): void {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            $this->page = 'panel'; // the language switch cannot lead to a POST address
            error_log('Panel: ' . $error::class . ' ' . $error->getCode());
            $this->view('panel/error', ['title' => t('panel.failed')], 503);
        });
    }

    // A message for the next page, shown once.
    protected function flash(string $key): void
    {
        $_SESSION['flash'] = $key;
    }

    protected function view(string $view, array $data = [], int $status = 200): void
    {
        $data += ['notice' => $_SESSION['flash'] ?? null, 'query' => []];
        unset($_SESSION['flash']);
        parent::view($view, $data, $status);
    }
}
