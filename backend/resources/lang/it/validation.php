<?php
return [

    'required' => 'Il campo :attribute è obbligatorio.',
    'string' => 'Il campo :attribute deve essere una stringa.',
    'unique' => 'Il campo :attribute è già stato utilizzato.',
    'max' => [
        'string' => 'Il campo :attribute non può contenere più di :max caratteri.',
    ],
    'min' => [
        'string' => 'Il campo :attribute deve contenere almeno :min caratteri.',
    ],
    'array' => 'Il campo :attribute deve essere un array.',
    'exists' => 'Il valore selezionato per :attribute non è valido.',

    'attributes' => [
        'name' => 'nome',
        'email' => 'email',
        'password' => 'password',
        'roles' => 'ruoli',
        'roles.*' => 'ogni ruolo',
        'permissions' => 'permessi',
        'permissions.*' => 'ogni permesso',
        'workspace_id' => 'spazio di lavoro',
    ],
    'current_password' => [
        'current_password_incorrect' => 'La password attuale non è corretta.',
    ],
];
