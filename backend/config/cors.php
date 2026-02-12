<?php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:4200',
        'http://127.0.0.1:4200',
        'http://192.168.1.5:4200',
        'http://192.168.100.19:4200',
        'http://192.168.100.19:8000',
        'https://avivirtualinterviewer.com',
        'https://www.avivirtualinterviewer.com',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
