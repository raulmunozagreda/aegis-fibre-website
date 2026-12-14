<?php

declare(strict_types=1);

abstract class Controller
{
    protected string $layout = 'layout';

    // $page is the route name. The layout needs it for the language switch.
    public function __construct(protected string $page)
    {
    }

    // Renders a view and places it inside the layout.
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $data['page'] = $this->page;

        $content = $this->render("pages/$view", $data);
        echo $this->render($this->layout, $data + ['content' => $content]);
    }

    // 303 makes the browser ask for the new page with GET, so reloading sends nothing again.
    protected function redirect(string $path): void
    {
        header("Location: $path", true, 303);
    }

    private function render(string $view, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . "/views/$view.php";
        return ob_get_clean();
    }
}
