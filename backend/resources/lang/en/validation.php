<?php
return [

    'required' => 'The :attribute field is required.',
    'string' => 'The :attribute must be a string.',
    'unique' => 'The :attribute has already been taken.',
    'max' => [
        'string' => 'The :attribute may not be greater than :max characters.',
    ],
    'min' => [
        'string' => 'The :attribute must be at least :min characters.',
    ],
    'array' => 'The :attribute must be an array.',
    'exists' => 'The selected :attribute is invalid.',

    'attributes' => [
        'name' => 'name',
        'email' => 'email address',
        'password' => 'password',
        'roles' => 'roles',
        'roles.*' => 'each role',
        'permissions' => 'permissions',
        'permissions.*' => 'each permission',
        'workspace_id' => 'workspace',
    ],

    
    'current_password' => [
        'current_password_incorrect' => 'The current password is incorrect.',
    ],
];
