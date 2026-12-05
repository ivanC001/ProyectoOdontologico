<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Líneas de restablecimiento de contraseña
    |--------------------------------------------------------------------------
    |
    | "sent", "user" y "throttled" comparten un mismo texto genérico para no
    | revelar si un correo está registrado (prevención de enumeración). La
    | respuesta HTTP también es idéntica: ver App\Http\Responses.
    |
    */

    'reset' => 'Tu contraseña ha sido restablecida.',
    'sent' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.',
    'throttled' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.',
    'token' => 'El enlace para restablecer la contraseña no es válido o ha expirado.',
    'user' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.',

];
