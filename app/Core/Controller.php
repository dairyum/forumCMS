<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;
use App\Services\Sanitizer;

abstract class Controller
{
    public function __construct(protected readonly Container $container)
    {
    }

    /** @return array<string, mixed>|null */
    protected function user(): ?array
    {
        return $this->container->make(Auth::class)->user();
    }

    /** @return array<string, mixed> */
    protected function requireUser(): array
    {
        $user = $this->user();

        if ($user === null) {
            throw new \App\Exceptions\UnauthorizedException();
        }

        return $user;
    }

    protected function forumContext(array $forum): array
    {
        return [
            'forum_id' => (int) $forum['id'],
            'category_id' => (int) ($forum['category_id'] ?? 0),
        ];
    }

    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        $html = $this->container->make(View::class)->render($template, $data);

        return Response::html($html, $status);
    }

    protected function json(mixed $data, int $status = 200, array $headers = []): Response
    {
        return Response::json($data, $status, $headers);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        if (!preg_match('#^(https?://|/)#i', $url)) {
            $url = url($url);
        }

        return Response::redirect($url, $status);
    }

    protected function back(Request $request, string $fallback = '/'): Response
    {
        $referer = $request->header('referer');

        if ($referer !== null) {
            $host = parse_url($referer, PHP_URL_HOST);
            $allowed = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($host === null || $host === $allowed) {
                return Response::redirect($referer);
            }
        }

        return Response::redirect($fallback);
    }

    protected function validate(Request $request, array $rules, array $messages = []): array
    {
        $validator = $this->container->make(Validator::class);
        $data = array_merge($request->all(), $request->files());

        if (!$validator->validate($data, $rules, $messages)) {
            throw new ValidationException($validator->errors());
        }

        return $validator->validated($rules);
    }

    protected function sanitize(string $html): string
    {
        return $this->container->make(Sanitizer::class)->clean($html);
    }

    protected function authorize(string $permission, ?array $context = null): void
    {
        $gate = $this->container->make(Gate::class);

        if (!$gate->allows($permission, $context)) {
            throw new \App\Exceptions\ForbiddenException();
        }
    }
}
