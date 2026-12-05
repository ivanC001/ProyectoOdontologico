<?php

/*
|--------------------------------------------------------------------------
| Configuración regional
|--------------------------------------------------------------------------
|
| Convenciones de presentación para Perú. Los instantes se almacenan siempre
| en UTC (config/app.php "timezone" y la conexión pgsql); "display_timezone"
| solo se usa para mostrar fechas y horas al usuario. Las fechas civiles
| (por ejemplo, fechas de nacimiento) se guardan como DATE, sin zona horaria.
|
| Los formatos "date_format" y "time_format" siguen la notación de patrones
| de Unicode/Intl (dd/MM/yyyy); sus equivalentes PHP están en "php_*".
|
*/

return [

    'country' => 'Perú',

    'country_code' => 'PE',

    'locale' => env('APP_LOCALE', 'es'),

    'display_locale' => 'es-PE',

    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'America/Lima'),

    'currency' => 'PEN',

    'currency_symbol' => 'S/',

    'date_format' => 'dd/MM/yyyy',

    'time_format' => 'HH:mm',

    'php_date_format' => 'd/m/Y',

    'php_time_format' => 'H:i',

];
