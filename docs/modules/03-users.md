# Módulo 03 — Usuarios

## Objetivo

Administrar las cuentas del personal y su acceso a las sucursales, y permitir que cada persona elija la sucursal en la que trabaja durante la sesión.

## Alcance

**Incluido**

- Listado, alta, edición y activación o desactivación de cuentas, **sin borrado** (trazabilidad). Solo administradores (ADR 0007).
- **Alta por invitación:** el administrador nunca escribe ni ve contraseñas. La persona recibe un enlace (válido 48 h y reenviable) para crear la suya, lo que también verifica su correo.
- **Cuentas desactivadas:**
    - No pueden iniciar sesión. El mensaje específico solo se muestra tras una contraseña correcta, así que no revela qué cuentas existen.
    - Sus sesiones abiertas se cierran y su token "recordarme" se invalida.
    - Un administrador no puede desactivarse a sí mismo.
- **Acceso por sucursal:** todas las sucursales activas (`all_branches`) o solo las asignadas (`branch_user`).
- **Selector de sucursal en el header:** muestra solo las sucursales **activas y accesibles**, guarda la elección en la sesión y vuelve a la sede principal (o a la primera accesible) si la elegida deja de estar disponible.
- **Último acceso** de cada cuenta.

**Excluido**

- Roles y permisos (Módulo 04), que reemplazará la regla transitoria `SYSTEM_ADMIN_EMAILS`.
- Que el personal cambie su propio acceso a sucursales.
- Auditoría con historial de cambios.

## Modelo de datos

| Cambio                                   | Detalle                                                                                                                                                    |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`                                  | `is_active` (por defecto `true`, con índice), `all_branches` (por defecto `false`), `last_login_at` (`timestamptz`) y `created_by` → `users` (`SET NULL`). |
| `branch_user`                            | Clave primaria `(branch_id, user_id)` con claves foráneas `ON DELETE CASCADE`.                                                                             |
| Broker `invitations` (`config/auth.php`) | Misma tabla `password_reset_tokens`, vencimiento de 2880 minutos (48 h). Una invitación nueva invalida la anterior.                                        |

## Implementación

| Pieza                                | Archivo                                                                                                                                                                                                        |
| ------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Servicio de acceso y sucursal activa | `app/Services/BranchAccess.php` (`accessibleBranches`, `canAccess`, `current`, `select`)                                                                                                                       |
| Autorización                         | `app/Policies/UserPolicy.php` (todo para administradores; `changeStatus` excluye la propia cuenta; `resendInvitation` solo para cuentas pendientes)                                                            |
| Acciones                             | `app/Actions/User/{InviteUser,UpdateUserAccount,ChangeUserStatus,SendUserInvitation}.php`                                                                                                                      |
| Notificación                         | `app/Notifications/UserInvitation.php` (correo en español)                                                                                                                                                     |
| Validación                           | `app/Http/Requests/User/{SaveUserRequest,UpdateUserStatusRequest}.php`, `app/Http/Requests/Auth/AcceptInvitationRequest.php`, `app/Http/Requests/SelectCurrentBranchRequest.php`                               |
| Controladores                        | `app/Http/Controllers/User/{UserController,UserStatusController,UserInvitationController}.php`, `app/Http/Controllers/Auth/AcceptInvitationController.php`, `app/Http/Controllers/CurrentBranchController.php` |
| Seguridad                            | `app/Http/Middleware/EnsureUserIsActive.php`, `Fortify::authenticateUsing` (FortifyServiceProvider), registro de `last_login_at` (AppServiceProvider), límite por IP en `POST /invitacion`                     |
| Rutas                                | `/usuarios` (index, crear, ficha, actualizar, `PATCH /estado`, `POST /invitacion`), `GET /invitacion/{token}` y `POST /invitacion` (invitados), `PUT /sucursal-activa`                                         |
| Frontend                             | `pages/users/{index,form}.tsx`, `pages/auth/accept-invitation.tsx`, `components/shared/branch-switcher.tsx`; filtro `can` en la navegación (`lib/navigation.ts`, `nav-main.tsx`)                               |

### Primer administrador

1. `php artisan app:create-user`: crea la cuenta verificada y con **acceso a todas las sucursales**.
2. Añade su correo a `SYSTEM_ADMIN_EMAILS` en `.env`.
3. Desde **Usuarios**, invita al resto del personal.

En desarrollo (`MAIL_MAILER=log`), los correos de invitación se escriben en `storage/logs/laravel-AAAA-MM-DD.log`.

## Decisiones y hallazgos

- **Valores por defecto en memoria:** el modelo `User` declara `is_active = true` y `all_branches = false`. Sin eso, un usuario recién creado en memoria se consideraba desactivado: las pruebas lo detectaron porque 64 de ellas fallaban.
- **Sin caché compartida en `BranchAccess`:** se descartó registrarlo como _scoped_, porque en contextos con varias peticiones por proceso (pruebas, colas, Octane) mostraba sucursales obsoletas. La caché vive solo dentro de cada instancia.
- **Tipos de fecha:** se corrigieron las anotaciones de los modelos a `CarbonImmutable`, el tipo real desde el Módulo 00 (lo detectó Larastan).

## Pruebas

- `tests/Feature/User/UserManagementTest.php`: middleware; 403 para quien no es administrador; invitación con acceso específico o total; validaciones (correo duplicado sin distinguir mayúsculas, sucursal inexistente o inactiva); edición; cambio de correo (verificación o nueva invitación); desactivación (sesiones y token "recordarme"); imposibilidad de desactivarse a sí mismo; reenvío de la invitación solo si está pendiente; listado sin campos sensibles.
- `tests/Feature/User/InvitationTest.php`: contenido del correo, página de aceptación, creación de la contraseña con verificación y posterior inicio de sesión, enlaces inválidos o vencidos, invalidación por una invitación nueva, bloqueo para usuarios con sesión y límite por IP.
- `tests/Feature/User/AccountStatusTest.php`: inicio de sesión bloqueado para cuentas inactivas (mensaje específico solo con la contraseña correcta), cierre de una sesión abierta y `last_login_at` sin tocar `updated_at`.
- `tests/Feature/Branch/CurrentBranchTest.php`: acceso total o limitado, sin sucursales, cambio de sucursal, rechazo de sucursales no accesibles, vuelta a la principal al desactivar y ausencia de contexto para invitados.
- **Verificación en el navegador** (DOM y consola; panel oculto, sin capturas): selector de sucursal y cambio; menú con "Usuarios" para el administrador; invitación con acceso a una sucursal; ficha con "Invitación pendiente"; enlace desde el log de correo; creación de la contraseña; inicio de sesión de la invitada con una sola sucursal, sin "Usuarios" en el menú y con 403 en `/usuarios`; consola sin errores.

## Criterios de aceptación

| Criterio                                                                           | Estado                                      |
| ---------------------------------------------------------------------------------- | ------------------------------------------- |
| Alta de cuentas por invitación, sin contraseñas conocidas por el administrador     | ✅                                          |
| Edición, activación y desactivación (sin borrado); sesiones cerradas al desactivar | ✅                                          |
| Las cuentas desactivadas no pueden iniciar sesión                                  | ✅                                          |
| Acceso a todas las sucursales o a sucursales específicas                           | ✅                                          |
| Selector de sucursal funcional, limitado a las sucursales accesibles y activas     | ✅                                          |
| Datos del personal visibles solo para administradores (backend 403)                | ✅                                          |
| Interfaz en español, accesible y responsive                                        | ✅ (revisión visual con capturas pendiente) |
| Pruebas, Pint, Larastan, TypeScript, lint y build                                  | ✅                                          |

## Riesgos y trabajo pendiente

- **Autorización transitoria** (`SYSTEM_ADMIN_EMAILS`) hasta el módulo de roles.
- **Sesiones con llave de acceso:** la passkey no pasa por `authenticateUsing`. Una cuenta inactiva que entre con llave de acceso sale en su siguiente petición (`EnsureUserIsActive`).
- **Correo real:** en producción hay que configurar un proveedor de correo (hoy `MAIL_MAILER=log`).
- **Sucursal activa:** los módulos operativos futuros deben usar `BranchAccess::current()` para registrar la sucursal responsable de cada operación.
