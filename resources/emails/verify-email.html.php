<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;

$siteName = $siteName ?? (string) config('app.name', 'NexusForum');
$username = $username ?? 'there';
$url = $url ?? '#';
$expiresText = __('mail.verify.expires');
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
                    <h1 style="margin:0 0 12px;font-size:22px"><?= e(__('mail.verify.subject', ['site' => $siteName])) ?></h1>
                    <p style="margin:0 0 16px;line-height:1.6"><?= e(__('mail.verify.body', ['site' => $siteName])) ?></p>
                    <p style="margin:0 0 24px"><a href="<?= e($url) ?>" style="display:inline-block;padding:12px 22px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:9px;font-weight:600"><?= e(__('mail.verify.action')) ?></a></p>
                    <p style="margin:0 0 8px;font-size:13px;color:#64748b"><?= e($expiresText) ?></p>
                    <p style="margin:0;font-size:13px;color:#64748b"><?= e(__('mail.verify.ignore')) ?></p>
                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:24px 0">
                    <p style="margin:0;font-size:12px;color:#94a3b8;word-break:break-all"><?= e($url) ?></p>
                </td></tr>
                <tr><td style="padding:16px 28px;background:#f8fafc;font-size:12px;color:#94a3b8"><?= e(__('mail.footer')) ?></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
