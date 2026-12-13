<?php

declare(strict_types=1);

return [
    'required' => 'El campo :attribute es obligatorio.',
    'email' => 'Introduce una dirección de correo válida.',
    'string' => 'El campo :attribute debe ser texto.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'numeric' => 'El campo :attribute debe ser numérico.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
        'numeric' => 'El campo :attribute debe ser mayor o igual a :min.',
    ],
    'max' => [
        'string' => 'El campo :attribute no puede superar :max caracteres.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
    ],
    'between' => [
        'numeric' => 'El campo :attribute debe estar entre :min y :max.',
    ],
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'same' => 'El campo :attribute debe coincidir con :other.',
    'in' => 'El valor seleccionado para :attribute no es válido.',
    'regex' => 'El formato del campo :attribute no es válido.',
    'unique' => 'El valor de :attribute ya está en uso.',
    'exists' => 'El valor seleccionado para :attribute no existe.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'accepted' => 'Debes aceptar :attribute.',
    'url' => 'El campo :attribute debe ser una URL válida.',
    'alpha_dash' => 'El campo :attribute solo puede contener letras, números, guiones y guiones bajos.',
    'username' => 'El nombre de usuario debe tener entre 3 y 30 caracteres y solo puede contener letras, números, puntos, guiones y guiones bajos.',
    'password' => [
        'length' => 'La contraseña debe tener al menos 10 caracteres.',
        'complexity' => 'La contraseña debe incluir mayúsculas, minúsculas y números.',
        'common' => 'Esta contraseña es demasiado común. Elige una más segura.',
    ],
    'file' => 'El archivo no se ha podido subir. Inténtalo de nuevo.',
    'max_size' => 'El archivo supera el tamaño máximo de :max MB.',
];
