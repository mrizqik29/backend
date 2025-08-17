<?php

return [

    'defaults' => [
        // 🔹 Ubah default guard ke 'api' supaya auth:api pakai JWT
        'guard' => 'api',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        // 🔹 Guard untuk JWT API
        'api' => [
            'driver' => 'jwt',
            'provider' => 'users_m',
            'hash' => false,
        ],
    ],

    'providers' => [
        // Bawaan Laravel
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],

        // 🔹 Provider baru untuk tabel user_m
        'users_m' => [
            'driver' => 'eloquent',
            'model' => App\Models\UserM::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
