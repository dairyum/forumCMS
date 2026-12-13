<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;

class MembersController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $this->container->make(UserRepository::class)->paginateMembers($request, 24);

        return $this->view('members.index', [
            'title' => __('nav.members'),
            'members' => $data['members'],
            'paginator' => $data['paginator'],
            'query' => (string) $request->query('q', ''),
            'sort' => (string) $request->query('sort', 'recent'),
            'activePage' => 'members',
        ]);
    }
}
