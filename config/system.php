<?php

/*
|--------------------------------------------------------------------------
| System administration (transitional)
|--------------------------------------------------------------------------
|
| Until the roles and permissions module exists, only the users whose e-mail
| is listed in SYSTEM_ADMIN_EMAILS (comma separated) may change the clinic's
| general settings. This is temporary and will be replaced by roles.
|
*/

return [

    'admin_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => strtolower(trim($email)),
        explode(',', (string) env('SYSTEM_ADMIN_EMAILS', '')),
    ))),

];
