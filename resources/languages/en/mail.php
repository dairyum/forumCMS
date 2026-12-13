<?php

declare(strict_types=1);

return [
    'test' => [
        'subject' => 'Test email from {site}',
        'body' => 'This is a test email sent from the administration panel. If you receive it, your SMTP configuration works.',
    ],
    'verify' => [
        'subject' => 'Verify your account on {site}',
        'body' => 'Welcome to {site}. Confirm your email address using the following link:',
        'action' => 'Verify email',
        'expires' => 'This link expires in 24 hours.',
        'ignore' => 'If you did not create an account, ignore this message.',
    ],
    'reset' => [
        'subject' => 'Reset your password on {site}',
        'body' => 'We received a request to reset your password. Click the following link:',
        'action' => 'Reset password',
        'expires' => 'This link expires in 60 minutes and can only be used once.',
        'ignore' => 'If you did not request this change, ignore this message. Your password will not be modified.',
    ],
    'welcome' => [
        'subject' => 'Welcome to {site}',
        'body' => 'Your account has been created successfully. You can now participate in the community.',
        'action' => 'Go to the forum',
    ],
    'notification' => [
        'subject' => 'New activity on {site}',
        'action' => 'View on site',
    ],
    'suspension' => [
        'subject' => 'Your account on {site} has been suspended',
        'body' => 'Your account has been suspended for the following reason:',
    ],
    'warning' => [
        'subject' => 'You have received a warning on {site}',
        'body' => 'You have received a moderation warning:',
    ],
    'footer' => 'This message was sent automatically. Please do not reply to this email.',
];
