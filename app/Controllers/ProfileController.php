<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\NotFoundException;
use App\Repositories\PostRepository;
use App\Repositories\UserRepository;
use App\Services\SearchService;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $username = (string) $request->routeParam('username');
        $repository = $this->container->make(UserRepository::class);
        $profile = $repository->profile($username);

        if ($profile === null || in_array((string) $profile['status'], ['suspended', 'deleted'], true)) {
            throw new NotFoundException();
        }

        $viewer = $this->user();
        $isSelf = $viewer !== null && (int) $viewer['id'] === (int) $profile['id'];
        $posts = $this->container->make(PostRepository::class)->recentByUser((int) $profile['id'], 10);

        return $this->view('profile.show', [
            'title' => __('profile.title', ['user' => $profile['display_name'] ?: $profile['username']]),
            'profile' => $profile,
            'latestPosts' => $posts,
            'badges' => $repository->badges((int) $profile['id']),
            'isFollowing' => $viewer !== null && $repository->isFollowing((int) $viewer['id'], (int) $profile['id']),
            'isBlocked' => $viewer !== null && $repository->isBlocked((int) $viewer['id'], (int) $profile['id']),
            'isSelf' => $isSelf,
            'activePage' => 'members',
        ]);
    }

    public function toggleFollow(Request $request): Response
    {
        $viewer = $this->requireUser();
        $target = $this->resolveTarget((string) $request->routeParam('username'), $viewer);

        if (!$this->container->make(\App\Core\Gate::class)->allows('follow.users')) {
            abort(403);
        }

        $db = $this->container->make(Database::class);
        $repository = $this->container->make(UserRepository::class);
        $following = $repository->isFollowing((int) $viewer['id'], (int) $target['id']);

        if ($following) {
            $db->execute(
                'DELETE FROM user_followers WHERE follower_id = ? AND followed_id = ?',
                [(int) $viewer['id'], (int) $target['id']]
            );
        } else {
            $db->execute(
                'INSERT IGNORE INTO user_followers (follower_id, followed_id, created_at) VALUES (?, ?, ?)',
                [(int) $viewer['id'], (int) $target['id'], utc_now()]
            );
            $this->container->make(\App\Services\NotificationService::class)->create([
                'user_id' => (int) $target['id'],
                'actor_id' => (int) $viewer['id'],
                'type' => 'follow',
                'title' => __('community.notifications.follow', ['actor' => $viewer['display_name'] ?: $viewer['username']]),
                'url' => route('profile.show', ['username' => $viewer['username']]),
                'icon' => 'users',
                'group_key' => 'follow:' . $viewer['id'],
            ]);
        }

        $message = $following
            ? __('community.actions.unfollowed', ['user' => $target['username']])
            : __('community.actions.followed', ['user' => $target['username']]);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'following' => !$following, 'message' => $message]);
        }

        $this->container->make(Session::class)->flash('success', $message);

        return $this->back($request);
    }

    public function toggleBlock(Request $request): Response
    {
        $viewer = $this->requireUser();
        $target = $this->resolveTarget((string) $request->routeParam('username'), $viewer);
        $db = $this->container->make(Database::class);
        $repository = $this->container->make(UserRepository::class);
        $blocked = $repository->isBlocked((int) $viewer['id'], (int) $target['id']);

        if ($blocked) {
            $db->execute(
                'DELETE FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?',
                [(int) $viewer['id'], (int) $target['id']]
            );
        } else {
            $db->execute(
                'INSERT IGNORE INTO user_blocks (blocker_id, blocked_id, created_at) VALUES (?, ?, ?)',
                [(int) $viewer['id'], (int) $target['id'], utc_now()]
            );
        }

        $message = $blocked
            ? __('community.actions.unblocked', ['user' => $target['username']])
            : __('community.actions.blocked', ['user' => $target['username']]);

        if ($request->wantsJson()) {
            return $this->json(['ok' => true, 'blocked' => !$blocked, 'message' => $message]);
        }

        $this->container->make(Session::class)->flash('success', $message);

        return $this->back($request);
    }

    public function search(Request $request): Response
    {
        $users = $this->container->make(UserRepository::class)->suggest((string) $request->query('q', ''), 8);

        return $this->json([
            'users' => array_map(static fn (array $user): array => [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'display_name' => $user['display_name'],
                'avatar' => avatar_url($user, 48),
                'url' => route('profile.show', ['username' => $user['username']]),
            ], $users),
        ]);
    }

    private function resolveTarget(string $username, array $viewer): array
    {
        $target = $this->container->make(UserRepository::class)->findByUsername($username);

        if ($target === null) {
            throw new NotFoundException();
        }

        if ((int) $target['id'] === (int) $viewer['id']) {
            abort(403);
        }

        return $target;
    }
}
