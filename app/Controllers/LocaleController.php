<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\I18n;
use App\Core\Request;

/** Switches the interface between English and Arabic and returns to the same page. */
final class LocaleController
{
    public function switch(Request $request): void
    {
        I18n::setLocale($request->string('to'));
        // From the website: go to a page of the software (e.g. /login) in the chosen language.
        $to = $request->string('back');
        if ($to !== '' && str_starts_with($to, '/') && !str_starts_with($to, '//') && !str_contains($to, '\\') && preg_match('#^/[A-Za-z0-9/_\-?=&.%]*$#', $to)) {
            redirect($to);
        }
        $back = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($back !== '' && parse_url($back, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
            header('Location: ' . $back, true, 302);
            exit;
        }
        redirect('/dashboard');
    }
}
