<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Models\SiteSettings;

/**
 * Public website (landing page and legal pages) served by the software itself: the domain opens
 * on the landing page; "Sign in" leads into the software in the language chosen on the website.
 */
final class LandingController
{
    public function home(Request $request): void
    {
        $this->page('index.html');
    }

    public function terms(Request $request): void
    {
        $this->page('terms.html');
    }

    public function privacy(Request $request): void
    {
        $this->page('privacy.html');
    }

    public function refund(Request $request): void
    {
        $this->page('refund.html');
    }

    private function page(string $file): void
    {
        $path = BASE_PATH . '/site/' . $file;
        if (!is_file($path)) {
            http_response_code(404);
            echo 'Page not found.';
            exit;
        }
        $html = (string) file_get_contents($path);
        $base = rtrim(url(''), '/');
        $ver = static fn (string $f): string => (string) @filemtime(BASE_PATH . '/site/assets/' . $f);

        // Website files live in /site; the pages are served from the software's own addresses.
        $html = preg_replace_callback('#(href|src)="assets/([^"]+)"#', static fn ($m) => $m[1] . '="' . $base . '/site/assets/' . $m[2] . '?v=' . $ver($m[2]) . '"', $html) ?? $html;
        $html = str_replace(['href="index.html"', 'href="terms.html"', 'href="privacy.html"', 'href="refund.html"'],
            ['href="' . $base . '/"', 'href="' . $base . '/terms"', 'href="' . $base . '/privacy"', 'href="' . $base . '/refund"'], $html);

        // Settings for the page: the software address, whether the visitor is signed in, the support number.
        $signedIn = Auth::check() && Auth::user() !== null;
        $wa = preg_replace('/\D/', '', SiteSettings::get('support_whatsapp', '+966554067962')) ?: '966554067962';
        $inject = '<script>window.SITE = window.SITE || {}; window.SITE.APP_URL = ' . json_encode($base) . '; window.SITE.SIGNED_IN = ' . ($signedIn ? 'true' : 'false') . ';</script>';
        $html = preg_replace('#(<script src="[^"]*/site/assets/config\.js[^"]*"></script>)#', '$1' . $inject, $html, 1) ?? $html;

        // New landing page (purple theme): it has its own header, Login button and WhatsApp button.
        if (str_contains($html, 'data-site="v2"')) {
            $site = '<script>window.SITE = ' . json_encode(['APP_URL' => $base, 'SIGNED_IN' => $signedIn, 'WA' => $wa], JSON_UNESCAPED_SLASHES) . ';</script>';
            $html = preg_replace('#</head>#', $site . "\n</head>", $html, 1) ?? $html;
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            exit;
        }

        $extra = <<<HTML
<a class="lp-wa" href="https://wa.me/{$wa}?text=Hello%20Namaa%2C%20I%20have%20a%20question." target="_blank" rel="noopener" aria-label="WhatsApp support" title="WhatsApp support">
  <svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><path fill="#fff" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.7c-2 0-3.9-.5-5.6-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7zm5.9-8c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2l-1 1.2c-.2.2-.4.2-.7.1a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.7 5 2.1.9 2.9 1 4 .8.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5l-.3-.3z"/></svg>
</a>
<style>
  .lp-wa { position: fixed; right: 22px; bottom: 22px; z-index: 60; display: grid; place-items: center; width: 56px; height: 56px; border-radius: 50%; background: #25d366; box-shadow: 0 12px 26px -8px rgba(37,211,102,.65); transition: transform .18s ease; }
  .lp-wa:hover { transform: translateY(-3px) scale(1.04); }
  [dir="rtl"] .lp-wa { right: auto; left: 22px; }
</style>
<script>
  // Sign in / Start free trial / Subscribe: open the software in the language chosen on the website.
  (function () {
    var base = window.SITE.APP_URL || '';
    // Already signed in (the sign-in is kept until "Sign out"): the button opens the dashboard.
    function dashLabel() {
      document.querySelectorAll('[data-app="/dashboard"].lp-to-dash').forEach(function (a) { a.textContent = (window.SITE_LANG && window.SITE_LANG() === 'ar') ? 'لوحة التحكم' : 'Go to dashboard'; });
    }
    if (window.SITE.SIGNED_IN) {
      document.querySelectorAll('[data-app="/login"]').forEach(function (a) { a.setAttribute('data-app', '/dashboard'); a.removeAttribute('data-t'); a.classList.add('lp-to-dash'); });
      dashLabel();
      document.addEventListener('site:lang', dashLabel);
    }
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[data-app]');
      if (!a) return;
      e.preventDefault();
      var lang = window.SITE_LANG ? window.SITE_LANG() : 'en';
      var path = a.getAttribute('data-app');
      window.location.href = base + '/lang?to=' + lang + '&back=' + encodeURIComponent(path);
    });
  })();
</script>
HTML;
        $html = str_replace('</body>', $extra . "\n</body>", $html);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }
}
