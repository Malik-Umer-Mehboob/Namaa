<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $data['toasts'] = $data['toasts'] ?? flash_toasts();
        extract($data, EXTR_SKIP);

        $viewFile = VIEW_PATH . '/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException('View not found.');
        }

        ob_start();
        include $viewFile;
        $content = ob_get_clean() ?: '';

        if ($layout === null) {
            echo $content;
            Session::clearFormState();
            return;
        }

        $layoutFile = VIEW_PATH . '/' . $layout . '.php';
        include $layoutFile;
        Session::clearFormState();
    }
}
