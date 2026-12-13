<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use Closure;

class EnsureNotInMaintenance
{
    public function __construct(private readonly Settings $settings)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->settings->bool('site.maintenance', false)) {
            return $next($request);
        }

        if (is_admin()) {
            return $next($request);
        }

        $path = $request->path();

        // Keep staff authentication available while the community is closed.
        if (str_starts_with($path, '/admin')
            || in_array($path, ['/login', '/logout', '/two-factor-challenge'], true)
            || str_starts_with($path, '/password')) {
            return $next($request);
        }

        $message = (string) $this->settings->get('site.maintenance_message', __('maintenance.default_message'));
        $siteName = (string) $this->settings->get('site.name', 'Vespera');
        $fontAwesome = e(asset('assets/vendor/fontawesome/css/all.min.css'));

        $html = '<!doctype html><html lang="' . e(locale()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . e(__('maintenance.title')) . ' · ' . e($siteName) . '</title>'
            . '<meta name="robots" content="noindex,nofollow">'
            . '<link rel="stylesheet" href="' . $fontAwesome . '">'
            . '<style>'
            . ':root{color-scheme:dark}*{box-sizing:border-box}'
            . 'body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font-family:"Segoe UI Variable","Segoe UI",system-ui,sans-serif;color:#f4f4f5;'
            . 'background:radial-gradient(900px 600px at 85% -10%,rgba(139,92,246,.28),transparent 62%),radial-gradient(700px 500px at -10% 110%,rgba(14,165,233,.16),transparent 65%),#0a0a0e}'
            . '.card{width:min(520px,100%);padding:42px 34px;text-align:center;border:1px solid rgba(255,255,255,.1);border-radius:24px;'
            . 'background:linear-gradient(160deg,rgba(31,31,39,.78),rgba(15,15,20,.7));box-shadow:0 50px 120px -50px rgba(0,0,0,.95),inset 0 1px 0 rgba(255,255,255,.08);'
            . '-webkit-backdrop-filter:blur(24px);backdrop-filter:blur(24px)}'
            . '.mark{width:54px;height:54px;margin:0 auto 18px;border-radius:16px;display:grid;place-items:center;color:#fff;font-size:1.25rem;'
            . 'background:linear-gradient(145deg,#8b5cf6,#d946ef);box-shadow:0 18px 40px -18px rgba(168,85,247,.9)}'
            . '.brand{font-size:1.45rem;font-weight:800;letter-spacing:-.035em;background:linear-gradient(90deg,#fff,#e9d5ff,#c4b5fd);-webkit-background-clip:text;background-clip:text;color:transparent}'
            . '.tagline{margin-top:4px;font-size:.78rem;color:#92929d}'
            . 'h1{margin:24px 0 10px;font-size:1.3rem;letter-spacing:-.02em}'
            . 'p{margin:0;color:#a1a1ab;line-height:1.65;font-size:.93rem}'
            . '.badge{display:inline-flex;align-items:center;gap:7px;margin-top:24px;padding:7px 13px;border-radius:999px;border:1px solid rgba(255,255,255,.09);'
            . 'background:rgba(255,255,255,.045);font-size:.72rem;color:#c4b5fd}'
            . '.footer{margin-top:26px;font-size:.68rem;color:#6f6f79}'
            . '</style></head><body><main class="card">'
            . '<div class="mark"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></div>'
            . '<div class="brand">' . e($siteName) . '</div>'
            . '<div class="tagline">' . e((string) $this->settings->get('site.tagline', __('community.community'))) . '</div>'
            . '<h1>' . e(__('maintenance.title')) . '</h1>'
            . '<p>' . e($message) . '</p>'
            . '<div class="badge"><i class="fa-solid fa-lock" aria-hidden="true"></i> ' . e(__('maintenance.title')) . '</div>'
            . '<div class="footer">© ' . date('Y') . ' ' . e($siteName) . '</div>'
            . '</main></body></html>';

        return new Response($html, 503, [
            'Retry-After' => '3600',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
