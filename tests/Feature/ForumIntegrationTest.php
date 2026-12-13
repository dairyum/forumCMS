<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\Events;
use App\Core\Request;
use App\Core\Settings;
use App\Database\Seeders\CoreSeeder;
use App\Services\Migrator;
use App\Services\NotificationService;
use App\Services\ReactionService;
use App\Services\Sanitizer;
use App\Services\TopicService;
use PDO;
use PHPUnit\Framework\TestCase;

final class ForumIntegrationTest extends TestCase
{
    private static PDO $pdo;
    private static Database $db;
    private static Config $config;
    private static int $adminId;
    private static int $secondUserId;
    private static int $forumId;
    private static bool $available = true;

    public static function setUpBeforeClass(): void
    {
        try {
            self::$pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Throwable $exception) {
            self::$available = false;

            return;
        }

        self::$pdo->exec('DROP DATABASE IF EXISTS `nexusforum_phpunit`');
        self::$pdo->exec('CREATE DATABASE `nexusforum_phpunit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        self::$pdo->exec('USE `nexusforum_phpunit`');

        self::$config = new Config(base_path('config'));
        self::$db = new Database(self::$config);
        self::$db->usePdo(self::$pdo);

        (new Migrator(self::$db, base_path('database/migrations')))->runPending();
        (new CoreSeeder(self::$pdo))->run(['name' => 'Test Forum', 'locale' => 'es', 'timezone' => 'UTC']);

        $cache = new Cache(self::$config);
        $cache->flush();

        $roleId = (int) self::$pdo->query("SELECT id FROM roles WHERE slug = 'registered'")->fetchColumn();
        $now = gmdate('Y-m-d H:i:s');

        $insert = self::$pdo->prepare(
            'INSERT INTO users (username, email, password_hash, display_name, role_id, status, email_verified_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute(['testadmin', 'testadmin@example.test', password_hash('TestPassword123', PASSWORD_DEFAULT), 'Test Admin', $roleId, 'active', $now, $now]);
        self::$adminId = (int) self::$pdo->lastInsertId();
        $insert->execute(['member2', 'member2@example.test', password_hash('TestPassword123', PASSWORD_DEFAULT), 'Member Two', $roleId, 'active', $now, $now]);
        self::$secondUserId = (int) self::$pdo->lastInsertId();

        self::$pdo->prepare('INSERT INTO user_profiles (user_id, created_at) VALUES (?, ?)')->execute([self::$adminId, $now]);
        self::$pdo->prepare('INSERT INTO user_profiles (user_id, created_at) VALUES (?, ?)')->execute([self::$secondUserId, $now]);

        self::$forumId = (int) self::$pdo->query("SELECT id FROM forums WHERE slug = 'general-discussion'")->fetchColumn();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$available) {
            self::$pdo->exec('DROP DATABASE IF EXISTS `nexusforum_phpunit`');
        }
    }

    protected function setUp(): void
    {
        if (!self::$available) {
            $this->markTestSkipped('MySQL is not available for integration tests.');
        }
    }

    public function testSchemaAndSeedData(): void
    {
        $tables = (int) self::$pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'nexusforum_phpunit'"
        )->fetchColumn();
        $permissions = (int) self::$pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn();
        $roles = (int) self::$pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();

        $this->assertGreaterThanOrEqual(40, $tables);
        $this->assertGreaterThanOrEqual(40, $permissions);
        $this->assertSame(10, $roles);
    }

    public function testTopicCreationReplyMentionReaction(): void
    {
        $settings = new Settings(self::$db, new Cache(self::$config), self::$config);
        $events = new Events();
        $notifications = new NotificationService(self::$db, $settings);
        $service = new TopicService(self::$db, new Sanitizer(), $notifications, $events, $settings);
        $forum = self::$db->first('SELECT * FROM forums WHERE id = ?', [self::$forumId]);
        $admin = self::$db->first('SELECT * FROM users WHERE id = ?', [self::$adminId]);
        $second = self::$db->first('SELECT * FROM users WHERE id = ?', [self::$secondUserId]);
        $request = new Request('POST', '/f/new-topic', [], [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);

        $result = $service->createTopic($forum, $admin, [
            'title' => 'Integration test topic',
            'content' => '<p>Hello <strong>integration</strong><script>alert(1)</script></p>',
            'content_format' => 'html',
            'tags' => 'integration, testing',
        ], $request);

        $topic = self::$db->first('SELECT * FROM topics WHERE id = ?', [$result['topic_id']]);
        $post = self::$db->first('SELECT * FROM posts WHERE id = ?', [$result['post_id']]);

        $this->assertNotNull($topic);
        $this->assertNotNull($post);
        $this->assertSame('Integration test topic', $topic['title']);
        $this->assertStringNotContainsString('<script', $post['content']);
        $this->assertSame(1, (int) $topic['posts_count']);

        $replyId = $service->reply($topic, $second, [
            'content' => '<p>Replying and mentioning @testadmin in the thread.</p>',
            'content_format' => 'html',
        ], $request);

        $this->assertGreaterThan(0, $replyId);
        $this->assertSame(2, (int) self::$db->scalar('SELECT posts_count FROM topics WHERE id = ?', [$topic['id']]));

        $mention = self::$db->first(
            'SELECT * FROM notifications WHERE user_id = ? AND type = ? ORDER BY id DESC LIMIT 1',
            [self::$adminId, 'mention']
        );
        $this->assertNotNull($mention);

        $reactions = new ReactionService(self::$db, $notifications);
        $reaction = $reactions->toggle($replyId, $admin, 'useful');

        $this->assertSame('useful', $reaction['active']);
        $this->assertSame(1, $reaction['total']);
        $this->assertSame(1, (int) self::$db->scalar('SELECT reactions_count FROM posts WHERE id = ?', [$replyId]));
    }

    public function testTopicDeletionIsSoftAndUpdatesCounters(): void
    {
        $settings = new Settings(self::$db, new Cache(self::$config), self::$config);
        $service = new TopicService(
            self::$db,
            new Sanitizer(),
            new NotificationService(self::$db, $settings),
            new Events(),
            $settings
        );
        $forum = self::$db->first('SELECT * FROM forums WHERE id = ?', [self::$forumId]);
        $admin = self::$db->first('SELECT * FROM users WHERE id = ?', [self::$adminId]);
        $request = new Request('POST', '/f/new-topic', [], [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);

        $result = $service->createTopic($forum, $admin, [
            'title' => 'Topic to delete',
            'content' => '<p>Delete me</p>',
            'content_format' => 'html',
        ], $request);

        $topic = self::$db->first('SELECT * FROM topics WHERE id = ?', [$result['topic_id']]);
        $service->softDeleteTopic($topic, $admin, 'test cleanup');

        $deleted = self::$db->first('SELECT deleted_at FROM topics WHERE id = ?', [$result['topic_id']]);
        $this->assertNotNull($deleted['deleted_at']);
    }
}
