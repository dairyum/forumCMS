<?php
$siteName = $siteName ?? (string) config('app.name', 'NexusForum');
$title = $title ?? __('mail.notification.subject', ['site' => $siteName]);
$body = $body ?? '';
$url = $url ?? '#';
echo $title . "\n\n";
if ($body !== '') {
    echo $body . "\n\n";
}
echo __('mail.notification.action') . ': ' . $url . "\n\n";
echo '-- ' . $siteName . "\n";
