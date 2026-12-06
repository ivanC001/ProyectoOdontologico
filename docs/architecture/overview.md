# Arquitectura general

## Contexto

Sistema de gestión para **una sola clínica odontológica** con sede principal y sucursales, en una sola aplicación y una sola base de datos centralizada. No es multiempresa, multi-tenant ni SaaS (ver [ADR 0001](../decisions/0001-single-clinic-multibranch.md)).

## Estilo arquitectónico

Monolito modular sobre las convenciones de Laravel ([ADR 0002](../decisions/0002-modular-monolith.md)):

```
Navegador (React + Inertia)
   │  peticiones Inertia (HTML inicial + JSON de páginas)
   ▼
Laravel 13
   ├─ Middleware web: AssignRequestId → sesión/CSRF → SecurityHeaders →
   │  EnsureUserIsActive → ThrottlePasswordResets → HandleAppearance →
   │  HandleInertiaRequests
   ├─ Autorización: Policies con permisos por rol (global o por sucursal)
   ├─ Fortify: login, 2FA, passkeys, recuperación de contraseña, verificación de correo
   ├─ Controllers delgados → Form Requests → Actions → Models (Eloquent)
   └─ PostgreSQL 17 (una base por entorno)
```

## Estructura real (módulo 00)

| Ruta                                                        | Contenido                                                                                                                                                                            |
| ----------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `app/Actions/Fortify`                                       | `CreateNewUser`, `ResetUserPassword` (lógica de negocio de cuentas).                                                                                                                 |
| `app/Concerns`                                              | Reglas de validación compartidas (perfil y contraseña).                                                                                                                              |
| `app/Console/Commands`                                      | `CreateUser` (`php artisan app:create-user`) y `AssignUserRole` (`php artisan app:assign-role`).                                                                                     |
| `app/Http/Controllers`                                      | `DashboardController`, `Settings/ProfileController`, `Settings/SecurityController`, `Clinic/ClinicController`, `Clinic/ClinicLogoController`.                                        |
| `app/Actions/Clinic`, `app/Policies`, `app/Rules`           | `UpdateClinicProfile`, `UpdateClinicSchedule`; Policies con permisos (clínica, sucursales, usuarios, roles, asignaciones y auditoría); reglas `Ruc` y `Ubigeo`.                      |
| `app/Models`                                                | `User` (estado, acceso a sucursales), `Clinic` (registro único), `Branch`, `BusinessHour`.                                                                                           |
| `app/Services`                                              | `BranchAccess`: sucursales accesibles y sucursal activa de la sesión (la usarán los módulos operativos).                                                                             |
| `app/Actions/User`, `app/Notifications`                     | `InviteUser`, `UpdateUserAccount`, `ChangeUserStatus`, `SendUserInvitation`, `ResendUserInvitation`; `UserInvitation`.                                                               |
| `app/Actions/Branch`, `app/Actions/Schedule`, `app/Support` | `SaveBranch`, `ChangeBranchStatus`, `CopyBranchSchedule`, `ReplaceBusinessHours`; `WeeklySchedule`.                                                                                  |
| `app/Http/Middleware`                                       | `AssignRequestId` (también el IP y el user agent para la auditoría), `SecurityHeaders`, `EnsureUserIsActive`, `ThrottlePasswordResets`, `HandleAppearance`, `HandleInertiaRequests`. |
| `app/Enums`, `app/Models/Concerns`                          | `Permission` (catálogo de permisos) y `AuditEvent`; `HasRoleAssignments` (resolución de permisos del usuario).                                                                       |
| `app/Actions/Role`, `app/Actions/Audit`                     | `SaveRole`, `DeleteRole`, `AssignRole`, `RevokeRoleAssignment`; `RecordAuditEvent`.                                                                                                  |
| `app/Http/Requests/Settings`                                | Form Requests de preferencias personales.                                                                                                                                            |
| `app/Http/Responses`                                        | `PasswordResetLinkResponse` (respuesta genérica anti-enumeración).                                                                                                                   |
| `config/regional.php`                                       | Configuración regional de Perú.                                                                                                                                                      |
| `database/postgres`                                         | Scripts del servidor PostgreSQL local y de usuarios/bases.                                                                                                                           |
| `lang/es`, `lang/es.json`                                   | Traducciones al español.                                                                                                                                                             |
| `resources/js/layouts`                                      | `app-layout` (administrativo), `auth-layout` (autenticación), `public-layout` (sitio público), `settings/layout`.                                                                    |
| `resources/js/components/shared`                            | Componentes propios reutilizables (PageHeader, PageContainer, EmptyState, FormField, StatusMessage, ThemeToggle, UserMenu).                                                          |
| `resources/js/components/ui`                                | Componentes oficiales de shadcn/ui del starter kit.                                                                                                                                  |
| `resources/js/lib/navigation.ts`                            | Navegación administrativa (módulos disponibles y futuros).                                                                                                                           |
| `resources/js/lib/format.ts`                                | Formato de fechas, horas y moneda.                                                                                                                                                   |
| `resources/js/pages`                                        | `public/home`, `auth/*`, `dashboard/index`, `settings/*`, `error`.                                                                                                                   |
| `tests/Feature`                                             | Pruebas Pest sobre PostgreSQL.                                                                                                                                                       |
| `docs/`                                                     | Arquitectura, decisiones (ADR) y módulos.                                                                                                                                            |

Las carpetas futuras (`Enums`, `Policies`, `Events`, `Jobs`, `Services`, etc.) se crearán cuando un módulo las necesite; no se crean vacías.

## Selección de layout

`resources/js/app.tsx` asigna el layout según el nombre de la página:
`public/*` → público, `auth/*` → autenticación, `settings/*` → administrativo + preferencias, `error` → sin layout, resto → administrativo.

## Preparación multisucursal (conceptual)

Implementado en el Módulo 02: sucursales (`branches`) y el horario de atención heredable y copiable (`business_hours`). Implementado en el Módulo 03: acceso de cada usuario a todas o a algunas sucursales (`branch_user`) y sucursal activa en la sesión (`BranchAccess`, selector del header). Queda pendiente para módulos posteriores (nombres tentativos `clinics`, `clinic_settings`, `branches`, `branch_settings`, `branch_user`). Precedencia de configuración prevista:

1. Restricciones obligatorias del sistema.
2. Configuración general de la clínica.
3. Configuración particular de la sucursal.
4. Preferencias individuales permitidas.

Los pacientes serán centralizados; citas, atenciones, pagos, caja e inventario registrarán la sucursal responsable. Al copiar configuraciones entre sucursales **nunca** se copiarán pacientes, historias clínicas, citas, usuarios, credenciales, existencias, saldos ni movimientos. No se usa `tenant_id` ni `organization_id`.

## Entornos

| Entorno     | Características                                                                                                                                |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| Development | Servidor PostgreSQL local del proyecto (127.0.0.1:5433), datos ficticios, `APP_DEBUG=true`.                                                    |
| Testing     | Base `odontologia_testing`, usuario propio, servicios externos simulados (mail `array`, colas `sync`).                                         |
| Staging     | Configuración similar a producción, datos ficticios o anonimizados. _(No configurado.)_                                                        |
| Production  | HTTPS, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, credenciales seguras, PostgreSQL no expuesto, backups y monitoreo. _(No configurado.)_ |
