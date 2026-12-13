<?php

declare(strict_types=1);

return [
    'required' => 'The :attribute field is required.',
    'email' => 'Enter a valid email address.',
    'string' => 'The :attribute field must be a string.',
    'integer' => 'The :attribute field must be an integer.',
    'numeric' => 'The :attribute field must be numeric.',
    'boolean' => 'The :attribute field must be true or false.',
    'min' => [
        'string' => 'The :attribute field must be at least :min characters.',
        'numeric' => 'The :attribute field must be at least :min.',
    ],
    'max' => [
        'string' => 'The :attribute field may not be greater than :max characters.',
        'numeric' => 'The :attribute field may not be greater than :max.',
    ],
    'between' => [
        'numeric' => 'The :attribute field must be between :min and :max.',
    ],
    'confirmed' => 'The :attribute confirmation does not match.',
    'same' => 'The :attribute field must match :other.',
    'in' => 'The selected :attribute value is invalid.',
    'regex' => 'The :attribute format is invalid.',
    'unique' => 'The :attribute value is already in use.',
    'exists' => 'The selected :attribute value does not exist.',
    'date' => 'The :attribute field is not a valid date.',
    'accepted' => 'You must accept :attribute.',
    'url' => 'The :attribute field must be a valid URL.',
    'alpha_dash' => 'The :attribute field may only contain letters, numbers, dashes and underscores.',
    'username' => 'The username must be 3-30 characters and may only contain letters, numbers, dots, dashes and underscores.',
    'password' => [
        'length' => 'The password must be at least 10 characters long.',
        'complexity' => 'The password must include upper case, lower case and numbers.',
        'common' => 'This password is too common. Choose a stronger one.',
    ],
    'file' => 'The file could not be uploaded. Please try again.',
    'max_size' => 'The file exceeds the maximum size of :max MB.',
];
