<?php
$siteName = $siteName ?? (string) config('app.name', 'NexusForum');
$username = $username ?? 'there';
$url = $url ?? '#';
echo $siteName . "\n\n";
echo __('mail.verify.body', ['site' => $siteName]) . "\n\n";
echo __('mail.verify.action') . ': ' . $url . "\n\n";
echo __('mail.verify.expires') . "\n";
echo __('mail.verify.ignore') . "\n\n";
echo '-- ' . $siteName . "\n";
