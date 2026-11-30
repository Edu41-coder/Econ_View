<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected Request $request;

    public function __construct(?Request $request = null)
    {
        $this->request = $request ?? new Request();
    }

    protected function render(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $viewPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php';
        $layoutPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $layout) . '.php';

        if (!is_file($viewPath) || !is_file($layoutPath)) {
            throw new \RuntimeException('No se encontró la vista o el layout solicitado.');
        }

        $flashMessages = Flash::consume();
        $page = array_merge([
            'title' => (string) Config::get('app.name'),
            'user' => Auth::user(),
            'appUrl' => (string) Config::get('app.url'),
            'showNavLinks' => true,
        ], $data);

        extract($page, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();
        require $layoutPath;
    }
}

