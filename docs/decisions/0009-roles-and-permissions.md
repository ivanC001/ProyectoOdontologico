# 0009. Roles y permisos propios, con alcance global o por sucursal

- **Estado:** Aceptada (06/12/2026). Reemplaza al [ADR 0007](0007-transitional-clinic-authorization.md).

## Contexto

La especificación (`PROJECT.md` §3 y módulo 04) pide:

- Un catálogo de permisos y roles predeterminados y personalizados.
- Roles **combinables** y asignados de forma **global o por sucursal**.
- Policies, auditoría y revocación.
- Denegar por defecto, impedir el escalamiento y que la administración no implique acceso clínico.

Hasta ahora, la administración se protegía con la regla transitoria `SYSTEM_ADMIN_EMAILS` (ADR 0007).

## Decisión

### Tablas propias, no Spatie Permission

Se evaluó `spatie/laravel-permission` (v8, compatible con Laravel 13). Según su documentación oficial y su código:

- Con la función de equipos, **cada asignación pertenece siempre a un equipo**: `model_has_roles.team_id` no admite nulos y forma parte de la clave primaria. Una asignación global válida en todas las sucursales, junto a otras por sucursal, no existe de forma nativa: habría que repetir la asignación en cada sucursal o reescribir sus relaciones.
- Registra un `Gate::before` que concede la habilidad si existe un permiso con ese nombre, sin consultar la Policy.
- No trae protección contra el escalamiento.

Por eso se crean tablas propias: `roles`, `role_permissions` y `role_assignments`, con `branch_id` nulo para las asignaciones globales.

### El catálogo vive en código

- Los permisos están en `App\Enums\Permission` (`modulo.accion`), con su etiqueta, descripción, módulo y si se pueden conceder por sucursal (`isBranchScopable()`).
- No hay tabla `permissions`. Las Policies dependen del enum, y una tabla duplicaría la fuente. `role_permissions.permission` guarda el valor, validado con `Rule::enum` y con un `CHECK` de formato. Los valores que salgan del catálogo se ignoran (`Permission::fromValues`).
- Los roles predeterminados y sus permisos se insertan con una **migración de datos con valores literales**. Cada módulo futuro añade sus casos al enum y los concede a los roles predeterminados con su propia migración, buscando los roles por `key`.

### Resolución (`App\Models\Concerns\HasRoleAssignments`)

- Solo ejercen permisos las cuentas **activas y verificadas**.
- **Asignación global:** concede todos los permisos del rol en todas las sucursales, también en las inactivas, porque la administración las necesita.
- **Asignación por sucursal:** concede solo los permisos `isBranchScopable()` del rol, solo en esa sucursal y solo mientras esté activa y sea accesible para la cuenta (`BranchAccess::canAccess`). Los permisos solo globales de esa asignación se ignoran.
- **Sin superusuario:** no hay `Gate::before`, comodines ni permisos implícitos. Una habilidad no definida se deniega.
- `hasPermission($permiso, $sucursal = null)`: `null` significa "globalmente". Las Policies operativas futuras deben pasar la sucursal del recurso y comprobar también `BranchAccess::canAccess()`.

### Contra el escalamiento

Todo pasa por un solo método, `hasGlobalPermissions()`.

- **Crear un rol:** sus permisos deben estar incluidos en los permisos globales del actor.
- **Editar un rol:** tanto los permisos anteriores como los nuevos deben estar incluidos en los del actor.
- **Eliminar un rol, asignarlo o revocarlo:** los permisos del rol deben estar incluidos en los del actor. Quien no puede conceder el rol de propietario tampoco puede quitarlo.
- **Dominancia sobre cuentas:** para editar, activar o desactivar una cuenta, o reenviarle la invitación, hay que tener de forma global todos los permisos asignados a esa cuenta. Impide tomar la cuenta del propietario cambiando su correo.
- Nadie se asigna ni se revoca roles a sí mismo.
- **El propietario es inmutable:** su rol no se edita ni se elimina, y siempre debe quedar al menos una cuenta activa y verificada con ese rol asignado globalmente. Se bloquea la fila del rol (`lockForUpdate`) para evitar carreras.
- `app:assign-role` se salta estas reglas **a propósito**: el acceso al servidor es la raíz de confianza y la vía para nombrar al primer propietario o recuperarse si no queda ninguno. Queda auditado sin actor.

## Alternativas consideradas

- **Spatie Permission con equipos = sucursales:** descartada por lo explicado arriba.
- **Tabla `permissions`:** duplicaría el enum sin aportar nada. Si algún día los permisos se definen sin código, se reevaluará.
- **Un `Gate::before` para el propietario:** contradice "denegar por defecto" y que la administración no implique acceso clínico.

## Consecuencias

- **Problema de delegación futuro:** cuando un rol clínico (por ejemplo, Odontólogo) tenga permisos clínicos, ni el Propietario ni el Administrador general podrán asignarlo si no tienen esos permisos. Habrá que decidirlo con el módulo correspondiente: por ejemplo, dar `roles.assign` y los permisos clínicos al Director clínico, o crear un permiso específico de delegación. El cambio queda acotado a `hasGlobalPermissions()` y a las Policies de roles.
- Los nueve roles clínicos y operativos se crean sin permisos y la interfaz lo indica.
- Una asignación por sucursal no se borra cuando la cuenta pierde el acceso a esa sucursal: deja de tener efecto y la ficha la muestra "sin efecto".
- `SYSTEM_ADMIN_EMAILS`, `config/system.php` y el trait `IdentifiesSystemAdministrators` se eliminan.
