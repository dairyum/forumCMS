<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Container;
use App\Core\Database;
use App\Core\Events;
use App\Core\Logger;
use Throwable;

/**
 * Loads active plugins from plugins/* directories. A plugin is only loaded
 * when its manifest matches its directory, its entry file resolves inside
 * the plugin directory, and it is marked active in the database.
 */
class PluginManager
{
    public function __construct(
        private readonly Database $db,
        private readonly Events $events,
        private readonly Container $container,
        private readonly Logger $logger
    ) {
    }

    public function boot(): void
    {
        if (is_file(storage_path('plugins.safe'))) {
            $this->logger->warning('Plugin safe mode is enabled; no plugins were loaded.');

            return;
        }

        $active = $this->db->select('SELECT * FROM plugins WHERE status = ?', ['active']);

        if ($active === []) {
            return;
        }

        $manifests = $this->discover();

        foreach ($active as $row) {
            $id = (string) $row['plugin_id'];

            if (!isset($manifests[$id])) {
                $this->markError($id, 'Plugin directory or manifest is missing.');

                continue;
            }

            $manifest = $manifests[$id];
            $entry = (string) ($manifest['entry'] ?? 'Plugin.php');
            $directory = $manifest['__directory'];
            $entryPath = realpath($directory . DIRECTORY_SEPARATOR . $entry);
            $directoryPath = realpath($directory);

            if ($entryPath === false || $directoryPath === false || !str_starts_with($entryPath, $directoryPath . DIRECTORY_SEPARATOR)) {
                $this->markError($id, 'Invalid plugin entry path.');

                continue;
            }

            try {
                $result = require $entryPath;

                if (is_callable($result)) {
                    $result($this->container, $this->events);
                } elseif (is_object($result) && method_exists($result, 'boot')) {
                    $result->boot($this->container, $this->events);
                } else {
                    throw new \RuntimeException('Plugin entry must return a callable or an object with boot().');
                }
            } catch (Throwable $exception) {
                $this->markError($id, $exception->getMessage());
                $this->logger->error('Plugin {id} failed to boot: {message}', [
                    'id' => $id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    private function discover(): array
    {
        $manifests = [];

        foreach (glob(base_path('plugins/*'), GLOB_ONLYDIR) ?: [] as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'plugin.json';

            if (!is_file($manifestPath)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);

            if (!is_array($manifest) || empty($manifest['id']) || !is_string($manifest['id'])) {
                continue;
            }

            if (preg_match('/^[a-z0-9][a-z0-9_-]*$/', $manifest['id']) !== 1) {
                continue;
            }

            $manifest['__directory'] = $directory;
            $manifests[$manifest['id']] = $manifest;
        }

        return $manifests;
    }

    private function markError(string $id, string $message): void
    {
        try {
            $this->db->execute(
                'UPDATE plugins SET status = ?, error_message = ? WHERE plugin_id = ?',
                ['error', mb_substr($message, 0, 2000), $id]
            );
        } catch (Throwable) {
        }
    }
}
