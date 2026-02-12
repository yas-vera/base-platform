<?php
return [

    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser una cadena de texto.',
    'unique' => 'El campo :attribute ya está en uso.',
    'max' => [
        'string' => 'El campo :attribute no debe ser mayor que :max caracteres.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'array' => 'El campo :attribute debe ser un arreglo.',
    'exists' => 'El campo :attribute no es válido.',

    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'roles' => 'roles',
        'roles.*' => 'cada rol',
        'permissions' => 'permisos',
        'permissions.*' => 'cada permiso',
        'workspace_id' => 'espacio de trabajo',
    ],
    'current_password' => [
        'current_password_incorrect' => 'La contraseña actual es incorrecta.',
    ],
];

