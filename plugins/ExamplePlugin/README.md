# Example Plugin

This starter plugin demonstrates the NexusForum extension contract.

- `plugin.json` describes the plugin, its version and compatibility.
- `Plugin.php` is the entry point. It returns a callable receiving the DI
  container and the event dispatcher.
- The plugin registers a `filter:theme.footer` listener that appends a badge
  to the public footer.

## Activation

1. Go to Administration → Plugins.
2. Activate **Example Plugin**.
3. Reload the public site. The footer badge appears.

Plugins run PHP with the privileges of the application process. There is no
sandbox. Install only packages you trust and keep backups before updating.

## Disabling safely

Create `storage/plugins.safe` to skip loading every plugin while you diagnose
an issue, or deactivate individual plugins from the admin panel.
