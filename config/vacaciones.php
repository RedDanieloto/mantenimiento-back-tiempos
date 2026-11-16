<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Contraseña de autorización de vacaciones
    |--------------------------------------------------------------------------
    |
    | Define VACACIONES_AUTH_PASSWORD (texto plano) o
    | VACACIONES_AUTH_PASSWORD_HASH (hash bcrypt/argon generado con Hash::make)
    | en el archivo .env. Nunca definas una contraseña fija aquí.
    |
    */
    'auth_password' => env('VACACIONES_AUTH_PASSWORD'),
    'auth_password_hash' => env('VACACIONES_AUTH_PASSWORD_HASH'),
];
