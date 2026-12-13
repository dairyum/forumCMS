<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;

class LocaleController extends Controller
{
    public function switch(Request $request): Response
    {
        $locale = (string) $request->routeParam('locale');
        $translator = $this->container->make(Translator::class);

        if (!$translator->isSupported($locale)) {
            abort(404);
        }

        $this->container->make(Session::class)->put('locale', $locale);
        $user = $this->user();

        if ($user !== null) {
            $this->container->make(\App\Core\Database::class)->execute(
                'UPDATE users SET locale = ? WHERE id = ?',
                [$locale, (int) $user['id']]
            );
        }

        $referer = $request->header('referer');
        $host = $referer !== null ? parse_url($referer, PHP_URL_HOST) : null;
        $allowed = parse_url((string) config('app.url'), PHP_URL_HOST);

        if ($referer !== null && ($host === null || $host === $allowed)) {
            return Response::redirect($referer);
        }

        return $this->redirect('/');
    }
}
