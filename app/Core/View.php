<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $data['toasts'] = $data['toasts'] ?? flash_toasts();
        if (I18n::isArabic()) {
            foreach ($data['toasts'] as &$t) {
                $t['message'] = I18n::text((string) ($t['message'] ?? ''));
            }
            unset($t);
        }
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
        // Arabic: the finished page is translated (client pages only; documents and admin stay as they are).
        $translate = I18n::isArabic() && in_array($layout, ['layouts/app', 'layouts/auth'], true);
        if ($translate) {
            ob_start();
        }
        include $layoutFile;
        if ($translate) {
            echo I18n::html(ob_get_clean() ?: '');
        }
        Session::clearFormState();
    }
}
