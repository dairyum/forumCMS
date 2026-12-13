<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ForumRepository;
use App\Repositories\TopicRepository;
use App\Repositories\UserRepository;

class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $forums = $this->container->make(ForumRepository::class);
        $users = $this->container->make(UserRepository::class);
        $topics = $this->container->make(TopicRepository::class);

        $categories = $forums->index();
        $userId = user_id();
        $unread = [];

        if ($userId !== null) {
            foreach ($categories as &$group) {
                foreach ($group['forums'] as &$forum) {
                    $forum['unread_count'] = $forums->unreadCount($userId, (int) $forum['id']);
                }
                unset($forum);
            }
            unset($group);
        }

        $feedSort = (string) $request->query('feed', 'newest');
        $feedSort = in_array($feedSort, ['newest', 'popular', 'recent'], true) ? $feedSort : 'newest';
        $feed = $forums->feed($feedSort, 8);

        $writableForums = [];

        foreach ($categories as $group) {
            foreach ($group['forums'] as $forum) {
                if ((int) $forum['is_read_only'] === 1 || (int) $forum['is_archived'] === 1) {
                    continue;
                }

                if (can('forum.create_topic', [
                    'forum_id' => (int) $forum['id'],
                    'category_id' => (int) $forum['category_id'],
                ])) {
                    $writableForums[] = $forum;
                }
            }
        }

        $onlineUsers = $users->online(8);

        if ($onlineUsers === []) {
            $onlineUsers = $users->recentActive(8);
        }

        $promptQuestion = __('community.spark.question');
        $promptUrl = $writableForums !== []
            ? route('topic.create', ['slug' => $writableForums[0]['slug'], 'title' => $promptQuestion])
            : route('login');

        return $this->view('home', [
            'title' => __('community.community'),
            'categories' => $categories,
            'feed' => $feed,
            'feedSort' => $feedSort,
            'writableForums' => $writableForums,
            'promptQuestion' => $promptQuestion,
            'promptUrl' => $promptUrl,
            'stats' => $forums->stats(),
            'latestTopics' => $forums->latestTopics(5),
            'onlineUsers' => $onlineUsers,
            'unreadTopics' => $userId !== null ? $topics->unreadTopicsCount($userId) : 0,
            'activePage' => 'home',
        ]);
    }
}
