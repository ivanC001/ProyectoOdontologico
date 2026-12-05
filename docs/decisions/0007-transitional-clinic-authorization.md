# 0007. Autorización transitoria de la configuración de la clínica

- **Estado:** Aceptada (05/12/2026). Será reemplazada por el módulo de roles y permisos.

## Contexto

El Módulo 01 permite modificar los datos legales de la clínica (razón social, RUC y dirección fiscal). El módulo de roles y permisos se implementará después, según el orden de la especificación. Sin una regla de autorización, cualquier usuario autenticado podría cambiar esos datos.

## Decisión

`App\Policies\ClinicPolicy`:

- `view`: cualquier usuario con el correo verificado.
- `update`: solo los usuarios cuyo correo figura en `SYSTEM_ADMIN_EMAILS` (`config('system.admin_emails')`).

La regla se aplica en el backend (Form Request y Policy). El frontend solo recibe `auth.can.manageClinic` para mostrar u ocultar los controles.

## Alternativas consideradas

- **Adelantar un módulo mínimo de roles:** cambia el orden acordado y amplía el alcance.
- **Cualquier usuario verificado:** rechazada por riesgo de modificación no autorizada de datos legales.
- **Columna `is_admin`:** rechazada por la especificación como solución de autorización.

## Consecuencias

- Cambiar los administradores requiere editar `.env` (y regenerar la caché de configuración si existe).
- **No** reutilizar `SYSTEM_ADMIN_EMAILS` en otros módulos: el módulo de roles y permisos debe sustituir esta Policy y eliminar la configuración transitoria.
