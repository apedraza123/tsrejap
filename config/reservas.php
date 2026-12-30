<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuración de Reservas (Fallback)
    |--------------------------------------------------------------------------
    */

    'timezone'   => env('APP_TIMEZONE', 'America/La_Paz'),

    'corte_hora' => '15:00:00',

    'capacidad'  => 300,

    /*
    |--------------------------------------------------------------------------
    | Parámetros de Seguridad OTP (Exclusivo desde .env)
    |--------------------------------------------------------------------------
    */

    'otp' => [
        'ttl_minutes'     => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts'    => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown' => (int) env('OTP_RESEND_COOLDOWN', 60),
    ],
];
