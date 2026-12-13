<?php

declare(strict_types=1);

return [
    'test' => [
        'subject' => 'Correo de prueba de {site}',
        'body' => 'Este es un correo de prueba enviado desde el panel de administración. Si lo recibes, la configuración SMTP funciona.',
    ],
    'verify' => [
        'subject' => 'Verifica tu cuenta en {site}',
        'body' => 'Bienvenido a {site}. Confirma tu correo electrónico con el siguiente enlace:',
        'action' => 'Verificar correo',
        'expires' => 'Este enlace caduca en 24 horas.',
        'ignore' => 'Si no has creado una cuenta, ignora este mensaje.',
    ],
    'reset' => [
        'subject' => 'Restablece tu contraseña en {site}',
        'body' => 'Hemos recibido una solicitud para restablecer tu contraseña. Pulsa el siguiente enlace:',
        'action' => 'Restablecer contraseña',
        'expires' => 'Este enlace caduca en 60 minutos y solo puede usarse una vez.',
        'ignore' => 'Si no solicitaste este cambio, ignora este mensaje. Tu contraseña no se modificará.',
    ],
    'welcome' => [
        'subject' => 'Bienvenido a {site}',
        'body' => 'Tu cuenta ha sido creada correctamente. Ya puedes participar en la comunidad.',
        'action' => 'Ir al foro',
    ],
    'notification' => [
        'subject' => 'Nueva actividad en {site}',
        'action' => 'Ver en el sitio',
    ],
    'suspension' => [
        'subject' => 'Tu cuenta en {site} ha sido suspendida',
        'body' => 'Tu cuenta ha sido suspendida por el siguiente motivo:',
    ],
    'warning' => [
        'subject' => 'Has recibido una advertencia en {site}',
        'body' => 'Has recibido una advertencia de moderación:',
    ],
    'footer' => 'Este mensaje se ha enviado automáticamente. Por favor, no respondas a este correo.',
];
