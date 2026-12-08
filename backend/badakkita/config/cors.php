<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | Frontend di public/web/ satu origin dengan API ini, jadi tidak butuh
    | CORS sama sekali. Berkas ini ada supaya frontend lain boleh memanggil
    | API ini secara eksplisit -- misalnya versi Cloudflare Worker di :8787.
    |
    | Autentikasi memakai bearer token Sanctum, bukan cookie, sehingga
    | supports_credentials tetap false dan daftar origin bisa dibatasi.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(explode(',', (string) env(
        'CORS_ALLOWED_ORIGINS',
        'http://localhost:8000,http://127.0.0.1:8000,http://localhost:8787'
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
