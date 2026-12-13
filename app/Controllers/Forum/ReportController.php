<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Repositories\PostRepository;
use App\Repositories\TopicRepository;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function storePost(Request $request): Response
    {
        $user = $this->requireUser();
        $post = $this->container->make(PostRepository::class)->find((int) $request->routeParam('id'));

        if ($post === null) {
            throw new NotFoundException();
        }

        if (!can('report.content')) {
            throw new ForbiddenException();
        }

        return $this->submit($request, 'post', (int) $post['id']);
    }

    public function storeTopic(Request $request): Response
    {
        $user = $this->requireUser();
        $topic = $this->container->make(TopicRepository::class)->find((int) $request->routeParam('id'));

        if ($topic === null) {
            throw new NotFoundException();
        }

        if (!can('report.content')) {
            throw new ForbiddenException();
        }

        return $this->submit($request, 'topic', (int) $topic['id']);
    }

    private function submit(Request $request, string $type, int $id): Response
    {
        $user = $this->requireUser();
        $reason = (string) $request->input('reason', 'other');
        $details = (string) $request->input('details', '');
        $created = $this->container->make(ReportService::class)->create($user, $type, $id, $reason, $details);

        if (!$created) {
            if ($request->wantsJson()) {
                return $this->json(['ok' => false, 'message' => __('community.report.already')], 409);
            }

            $this->container->make(\App\Core\Session::class)->flash('status', __('community.report.already'));

            return $this->back($request);
        }

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'message' => __('community.report.sent')]);
        }

        $this->container->make(\App\Core\Session::class)->flash('success', __('community.report.sent'));

        return $this->back($request);
    }
}
