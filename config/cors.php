<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'register', 'logout', 'storage/*', 'wallet', 'wallet/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',
        'http://localhost:5174',
        'http://127.0.0.1:5173',
        'http://127.0.0.1:5174',
        'http://10.47.157.251:5173',
        'http://10.159.184.65:5173',
        'http://192.168.1.243:5173',
        'http://192.168.1.152:5173',
        'http://192.168.1.152:5174',
    ],

    /*
    | En local uniquement, on autorise toutes les adresses IP privees
    | (192.168.x.x, 10.x.x.x, 172.16-31.x.x) sur les ports de dev Vite.
    | Cela evite de modifier ce fichier a chaque changement de reseau
    | pour tester depuis un telephone. Desactive hors environnement local.
    */
    'allowed_origins_patterns' => env('APP_ENV') === 'local' ? [
        '#^http://(192\.168\.\d{1,3}\.\d{1,3}|10\.\d{1,3}\.\d{1,3}\.\d{1,3}|172\.(1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3}):(5173|5174)$#',
    ] : [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
