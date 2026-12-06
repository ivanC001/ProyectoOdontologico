# 0007. Autorización transitoria de los módulos de administración

- **Estado:** Reemplazada por el [ADR 0009](0009-roles-and-permissions.md) (06/12/2026, módulo 04). Aceptada el 05/12/2026 y ampliada en el módulo 02. El trait, `config/system.php` y `SYSTEM_ADMIN_EMAILS` ya no existen.

## Contexto

Los módulos de administración (01 Clínica, 02 Sucursales y 03 Usuarios) modifican datos sensibles de la organización: razón social, RUC, sedes, horarios y cuentas. Según el orden de la especificación, el módulo de roles y permisos llega después (04). Sin una regla de autorización, cualquier usuario autenticado podría cambiar esos datos.

## Decisión

- Un **administrador del sistema** es un usuario con el correo verificado e incluido en `SYSTEM_ADMIN_EMAILS` (`config('system.admin_emails')`).
- La regla vive en un único lugar, `App\Policies\Concerns\IdentifiesSystemAdministrators`, y la usan `ClinicPolicy` y `BranchPolicy` (y después la del módulo de usuarios).
- Ver: cualquier usuario verificado. Crear, editar o cambiar el estado: solo administradores del sistema.
- La autorización se aplica en el backend (Form Requests y Policies). El frontend solo recibe `auth.can.*` para mostrar u ocultar controles.

### Historial

- **Módulo 01:** se creó solo para la configuración de la clínica.
- **Módulo 02:** el usuario aprobó ampliarla a los módulos de administración hasta el módulo de roles.

## Alternativas consideradas

- **Adelantar un módulo mínimo de roles:** cambia el orden acordado.
- **Cualquier usuario verificado:** rechazada por riesgo de modificación no autorizada.
- **Columna `is_admin`:** rechazada por la especificación.

## Consecuencias

- Cambiar los administradores requiere editar `.env` (y regenerar la caché de configuración si existe).
- **Solo** para los módulos de administración (clínica, sucursales y usuarios). Los módulos operativos y clínicos **no** deben usarla: requieren el módulo de roles y permisos.
- El módulo de roles debe reemplazar el trait, las Policies afectadas y `SYSTEM_ADMIN_EMAILS`.
