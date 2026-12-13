<?php
$siteName = $siteName ?? (string) config('app.name', 'NexusForum');
$username = $username ?? 'there';
$url = $url ?? '#';
echo $siteName . "\n\n";
echo __('mail.reset.body') . "\n\n";
echo __('mail.reset.action') . ': ' . $url . "\n\n";
echo __('mail.reset.expires') . "\n";
echo __('mail.reset.ignore') . "\n\n";
echo '-- ' . $siteName . "\n";
