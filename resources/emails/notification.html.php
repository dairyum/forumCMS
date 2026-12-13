<?php
$siteName = $siteName ?? (string) config('app.name', 'NexusForum');
$title = $title ?? __('mail.notification.subject', ['site' => $siteName]);
$body = $body ?? '';
$url = $url ?? '#';
$action = __('mail.notification.action');
?>
<!doctype html>
<html lang="<?= e(locale()) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($siteName) ?></title></head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:system-ui,-apple-system,'Segoe UI',Arial,sans-serif;color:#0f172a">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:32px 12px">
        <tr><td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden">
                <tr><td style="padding:24px 28px;background:#4f46e5;color:#ffffff;font-size:20px;font-weight:700"><?= e($siteName) ?></td></tr>
                <tr><td style="padding:28px">
                    <h1 style="margin:0 0 12px;font-size:20px"><?= e($title) ?></h1>
                    <?php if ($body !== ''): ?><p style="margin:0 0 16px;line-height:1.6;color:#334155"><?= e($body) ?></p><?php endif; ?>
                    <p style="margin:0 0 24px"><a href="<?= e($url) ?>" style="display:inline-block;padding:12px 22px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:9px;font-weight:600"><?= e($action) ?></a></p>
                </td></tr>
                <tr><td style="padding:16px 28px;background:#f8fafc;font-size:12px;color:#94a3b8"><?= e(__('mail.footer')) ?></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
