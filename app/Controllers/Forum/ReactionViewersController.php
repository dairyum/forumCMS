<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Repositories\PostRepository;
use App\Services\ReactionService;

class ReactionViewersController extends Controller
{
    public function index(Request $request): Response
    {
        $post = $this->container->make(PostRepository::class)->find((int) $request->routeParam('id'));

        if ($post === null) {
            throw new NotFoundException();
        }

        $users = $this->container->make(ReactionService::class)->users((int) $post['id']);

        return $this->json(['users' => $users]);
    }
}
