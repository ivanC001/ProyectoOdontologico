# Módulo 04 — Roles y permisos

## Objetivo

Reemplazar la regla transitoria `SYSTEM_ADMIN_EMAILS` (ADR 0007) por roles combinables, con permisos asignados de forma global o por sucursal. Añadir la auditoría común de los cambios administrativos. Decisiones: [ADR 0009](../decisions/0009-roles-and-permissions.md) (roles y permisos) y [ADR 0010](../decisions/0010-audit-log.md) (auditoría).

## Alcance

**Incluido (backend y contrato de datos; las vistas las diseña Codex, ADR 0008)**

- Catálogo de permisos en código (`App\Enums\Permission`) con los permisos de los módulos existentes.
- Los 14 roles internos de la especificación, más roles personalizados.
- Asignación de roles a las cuentas, global o por sucursal, y su revocación.
- Policies de clínica, sucursales y usuarios reescritas con permisos, y nuevas Policies de roles, asignaciones y auditoría.
- Reglas contra el escalamiento, dominancia sobre cuentas y protección del último propietario.
- Auditoría de los cambios administrativos de los módulos 01–04 y visor de solo lectura.
- Comando `app:assign-role` para nombrar al primer propietario o recuperarse si no queda ninguno.
- Vistas, que por pedido del usuario implementó Claude Code (excepción puntual al ADR 0008):
    - Listado y editor de roles.
    - Visor de auditoría con filtros y detalle.
    - Tarjeta "Roles" en la ficha de usuario, con modo de solo lectura.
    - Sede principal condicionada a `canDesignateMain`.
    - Entradas del menú.

**Excluido**

- **Permisos de módulos futuros**, por ejemplo `staff.*` del módulo 05: los añade cada módulo.
- **Rol de paciente:** pertenece al portal, módulo 21.
- **Auditoría de accesos:** inicio de sesión, intentos fallidos, 2FA, recuperación de contraseña e intentos denegados.
- **Roles en el formulario de invitación:** se asignan desde la ficha, una vez creada la cuenta.

## Modelo de datos

| Tabla              | Detalle                                                                                                                                                                                                                        |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `roles`            | `key` (rol predeterminado, único; nulo en los personalizados), `name` (único sin distinguir mayúsculas), `description`, `created_by` y `updated_by`.                                                                           |
| `role_permissions` | `role_id` y `permission` (valor del enum, `CHECK` de formato `modulo.accion`), con PK compuesta.                                                                                                                               |
| `role_assignments` | `user_id`, `role_id` (`RESTRICT`), `branch_id` (nulo significa global) y `assigned_by`. Único `(user_id, role_id, branch_id) NULLS NOT DISTINCT`.                                                                              |
| `audit_logs`       | `occurred_at`, `actor_id`, `branch_id` (sucursal afectada), `event`, `subject_type` y `subject_id`, `old_values` y `new_values` (`jsonb`), `ip`, `user_agent` y `request_id`. Triggers que rechazan UPDATE, DELETE y TRUNCATE. |

## Catálogo y roles iniciales

| Permiso                  | Alcance  | Para qué                                       |
| ------------------------ | -------- | ---------------------------------------------- |
| `clinic.update`          | Global   | Datos, logo y horario general de la clínica.   |
| `branches.create`        | Global   | Crear sucursales.                              |
| `branches.update`        | Sucursal | Datos y horario de esa sucursal.               |
| `branches.change_status` | Global   | Activar o desactivar sucursales.               |
| `users.view`             | Global   | Ver el personal.                               |
| `users.manage`           | Global   | Invitar, editar y reenviar invitaciones.       |
| `users.change_status`    | Global   | Activar o desactivar cuentas.                  |
| `roles.view`             | Global   | Ver los roles.                                 |
| `roles.manage`           | Global   | Crear, editar y eliminar roles personalizados. |
| `roles.assign`           | Global   | Asignar y revocar roles.                       |
| `audit.view`             | Global   | Ver la auditoría.                              |

| Rol                                                                                                                   | Permisos                                                                                |
| --------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------- |
| Propietario (`owner`)                                                                                                 | Los 11. No se edita ni se elimina.                                                      |
| Administrador general                                                                                                 | Todos menos `roles.manage`.                                                             |
| Superadministrador técnico                                                                                            | `users.view`, `users.manage`, `users.change_status`, `roles.view` y `audit.view`.       |
| Administrador de sede                                                                                                 | `branches.update` (se asigna por sucursal).                                             |
| Auditor                                                                                                               | `audit.view`, `roles.view` y `users.view`.                                              |
| Director clínico, Odontólogo, Especialista, Asistente dental, Recepcionista, Cajero, Contador, Almacenero y Marketing | Ninguno todavía: llegarán con sus módulos. La administración no implica acceso clínico. |

## Reglas de negocio

- **Denegar por defecto:** solo las cuentas activas y verificadas ejercen permisos. No hay superusuario.
- **Asignación global:** vale en todas las sucursales.
- **Asignación por sucursal:**
    - Concede solo los permisos aplicables por sucursal, en esa sucursal, mientras esté activa y la cuenta tenga acceso a ella.
    - Para crearla, la sucursal debe ser accesible para la cuenta.
    - Si la cuenta pierde el acceso, la asignación no se borra: queda "sin efecto".
- **Contra el escalamiento:**
    - Nadie concede, edita, elimina, asigna ni revoca un rol con permisos que no tenga de forma global.
    - Nadie cambia sus propios roles.
    - Nadie modifica una cuenta con más permisos que los suyos: ni sus datos, ni su correo, ni su estado, ni le reenvía la invitación.
- **Propietario:**
    - Su rol es inmutable.
    - Siempre queda al menos una cuenta activa y verificada con el rol asignado globalmente: no se revoca ni se desactiva la última.
- **Roles predeterminados:** conservan su nombre y descripción; solo cambian sus permisos.
- **Roles personalizados:** se eliminan solo sin asignaciones.
- **Sede principal:** designarla exige el permiso global de editar sucursales. Un administrador de sede no puede hacerlo.

## Implementación

| Pieza                 | Archivo                                                                                                                                                                                            |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Catálogo y eventos    | `app/Enums/Permission.php` y `app/Enums/AuditEvent.php`                                                                                                                                            |
| Migraciones           | `database/migrations/2026_12_06_00000{1..5}_*.php` (la 000005 inserta los roles predeterminados)                                                                                                   |
| Modelos               | `app/Models/{Role,RolePermission,RoleAssignment,AuditLog}.php`; `app/Models/Concerns/HasRoleAssignments.php` (`hasPermission`, `globalPermissions`, `assignedPermissions`, `hasGlobalPermissions`) |
| Policies              | `app/Policies/{ClinicPolicy,BranchPolicy,UserPolicy,RolePolicy,RoleAssignmentPolicy,AuditLogPolicy}.php`                                                                                           |
| Actions               | `app/Actions/Role/{SaveRole,DeleteRole,AssignRole,RevokeRoleAssignment}.php`; `app/Actions/Audit/RecordAuditEvent.php`; nuevas `Clinic/UpdateClinicSchedule` y `User/ResendUserInvitation`         |
| Validación            | `app/Http/Requests/Role/{SaveRoleRequest,DeleteRoleRequest}.php`, `User/{StoreRoleAssignmentRequest,DestroyRoleAssignmentRequest}.php` y `Audit/IndexAuditLogRequest.php`                          |
| Controladores y rutas | `Role/RoleController`, `User/UserRoleAssignmentController` y `Audit/AuditLogController`. Rutas `roles.*`, `users.roles.store`, `users.roles.destroy` (con _scoped bindings_) y `audit.index`       |
| Contexto de auditoría | `AssignRequestId` añade al `Context` oculto el IP y el user agent                                                                                                                                  |
| Consola               | `app/Console/Commands/AssignUserRole.php` (`app:assign-role`); `CreateUser` audita la creación                                                                                                     |
| Contrato              | `resources/js/types/{role,audit,auth}.ts`, páginas mínimas `pages/roles/{index,form}.tsx` y `pages/audit/index.tsx`, y `docs/frontend/README.md`                                                   |
| Datos de demostración | `DemoSeeder`: admin → Propietario; recepción → Recepcionista en Central; odontología → Odontólogo en Central y Miraflores                                                                          |

### Primer propietario

```bash
php artisan app:create-user
php artisan app:assign-role <correo> owner
```

## Decisiones y hallazgos

- **Spatie Permission descartado:** cada asignación pertenece siempre a un equipo, así que no admite una asignación global junto a otras por sucursal. Además, su `Gate::before` puede saltarse las Policies (ADR 0009).
- **Sin tabla `permissions`:** el catálogo es el enum. La migración de datos usa valores literales para no cambiar una vez publicada.
- **`jsonb` reordena las claves:** las pruebas comparan `old_values` y `new_values` sin depender del orden.
- **`is_active` de un modelo recién creado:** no está cargado (lo pone el valor por defecto de la base). La resolución no lo lee del modelo: `BranchAccess::canAccess()` consulta la base.
- **Claves foráneas de `audit_logs` con RESTRICT:** con SET NULL, borrar un usuario sería un UPDATE que el trigger rechazaría.
- **Logs técnicos reemplazados:** los `Log::info` de las Actions administrativas se sustituyeron por la auditoría.

## Pruebas

- `tests/Unit/PermissionTest.php`: catálogo, formato, etiquetas, alcance y eventos.
- `tests/Feature/Role/PredefinedRolesTest.php`:
    - Los 14 roles y la matriz de permisos.
    - Ningún permiso guardado fuera del catálogo.
    - Restricciones de nombre, formato y unicidad (`NULLS NOT DISTINCT`), y `RESTRICT` al borrar un rol asignado.
- `tests/Feature/Authorization/PermissionResolutionTest.php`:
    - Denegación por defecto; alcance global frente a sucursal.
    - Pérdida de acceso o sucursal inactiva; cuentas inactivas o sin verificar; unión de roles.
    - Sin superusuario; `system.admin_emails` ya no concede nada.
- `tests/Feature/Role/RoleManagementTest.php`:
    - Middleware y 403; recuento de usuarios distintos.
    - Auditor en solo lectura.
    - Creación, validaciones y escalamiento; edición con diferencias auditadas.
    - Propietario inmutable; eliminación.
- `tests/Feature/Role/RoleAssignmentTest.php`:
    - Asignación global o por sucursal; validaciones; nadie se asigna a sí mismo.
    - Escalamiento: el administrador general no asigna ni revoca al propietario; el superadministrador técnico no asigna roles.
    - Último propietario activo; IDOR (404).
    - Cuenta pendiente sin efecto; auditoría con la sucursal; roles asignables según quien mira.
- `tests/Feature/Audit/AuditLogTest.php`:
    - Una entrada por cambio de clínica, horario, sucursales y cuentas, sin secretos.
    - IP, user agent y `request_id` en HTTP; actor nulo en consola.
    - UPDATE, DELETE y TRUNCATE rechazados; un cambio fallido no deja entrada.
- `tests/Feature/Audit/AuditViewerTest.php`: permiso, orden, etiquetas, filtros (fechas de Lima), validación y paginación por cursor.
- `tests/Feature/Console/AssignRoleCommandTest.php`: primer propietario, sucursal por código, errores, duplicado y confirmación en producción.
- **Pruebas existentes ajustadas:**
    - Ya no usan `SYSTEM_ADMIN_EMAILS`.
    - Dominancia y último propietario en `UserManagementTest`.
    - Administrador de sede en `BranchManagementTest`.
    - Administrador general y auditor en `ClinicSettingsTest`.
    - Roles en `DemoSeederTest`.

## Criterios de aceptación

| Criterio                                                                                        | Estado                                         |
| ----------------------------------------------------------------------------------------------- | ---------------------------------------------- |
| Catálogo de permisos, roles predeterminados y personalizados                                    | ✅                                             |
| Asignación global o por sucursal, combinable, con revocación                                    | ✅                                             |
| Denegar por defecto; la administración no implica acceso clínico                                | ✅                                             |
| Impedir el escalamiento (inclusión de permisos, dominancia, autoasignación, último propietario) | ✅                                             |
| `SYSTEM_ADMIN_EMAILS` reemplazado en Policies, pruebas, seeder y documentación                  | ✅                                             |
| Auditoría de los cambios administrativos de los módulos 01–04, solo de inserción, con visor     | ✅                                             |
| Pruebas negativas por sucursal                                                                  | ✅                                             |
| Pruebas, Pint, Larastan, TypeScript, lint y build                                               | ✅ (ver el informe del módulo)                 |
| Interfaz en español, accesible y responsive                                                     | ✅ (revisión visual en el navegador pendiente) |

## Riesgos y trabajo pendiente

- **Delegación de roles clínicos:** con la regla estricta, nadie podrá asignar un rol con permisos que no tenga. Se decidirá con el primer módulo clínico (ADR 0009).
- **Auditoría de accesos e intentos denegados:** pendiente (ADR 0010).
- **Producción:** aplicar `REVOKE UPDATE, DELETE, TRUNCATE ON audit_logs` al rol de la aplicación y configurar los proxies de confianza para que el IP auditado sea el del cliente.
- **Cambio del propio correo del último propietario:** su cuenta queda sin verificar y sin permisos hasta que confirme el correo. La recuperación es `app:assign-role` con otra cuenta o verificar el correo.
- **Bases compartidas entre worktrees:** las pruebas de varias ramas sobre `odontologia_testing` no deben correr a la vez (riesgo C8 del tablero de coordinación).
