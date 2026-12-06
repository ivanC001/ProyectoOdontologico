# Flujo de trabajo: backend → vistas

El trabajo se divide en dos partes:

- **Claude Code** se encarga del backend: modelos, migraciones, rutas, controladores, Form Requests, Policies, Actions, pruebas Pest y el contrato de datos de cada página.
- **Codex** programa las vistas: páginas, componentes, layouts y estilos en `resources/js` y `resources/css`, siguiendo [`resources/js/AGENTS.md`](../../resources/js/AGENTS.md).

## Cómo se pasa el trabajo

1. **Backend primero.** Para cada pantalla nueva, el backend deja lista la ruta, el controlador con `Inertia::render('<módulo>/<vista>', props)`, la validación, la autorización y las pruebas. Los tipos TypeScript de las props van en `resources/js/types/` y el contrato en la tabla de este documento. Si hace falta, el backend crea también una página mínima con la estructura correcta, que Codex luego diseña.
2. **Vistas después.** Codex implementa la interfaz con esas props y rutas (Wayfinder) y verifica con `npm run types:check`, `npm run check` y `npm run build`.
3. **Si a la vista le falta algo** (un dato, una acción, un permiso), Codex no edita PHP: lo anota en [`backend-requests.md`](backend-requests.md). El backend lo implementa, actualiza el contrato y marca la solicitud como resuelta.
4. **Revisión del usuario.** El usuario revisa la vista en el navegador con los datos de demostración y aprueba antes de pasar al siguiente módulo.

### Git y trabajo en paralelo

- Cada agente trabaja en **su propia rama**: por ejemplo `feature/modulo-04-roles` para el backend y `feature/vistas-modulo-04` para las vistas.
- Dos agentes no deben editar a la vez la misma copia de trabajo. Para trabajar en paralelo, usa una copia aparte con `git worktree add ../odontologia-vistas <rama>`. Esa copia necesita su propio `npm install` y `composer install`, y su propio `.env`, que se copia y no se versiona. Si no, se trabaja por turnos.
- Ningún agente hace push, merge, rebase ni `reset --hard` sin autorización del usuario.

## Previsualizar con datos de demostración

Solo en desarrollo, sobre una base vacía:

```powershell
.\database\postgres\local-server.ps1 start   # PostgreSQL del proyecto (127.0.0.1:5433)
php artisan migrate                          # si hay migraciones pendientes
php artisan db:seed                          # datos ficticios (DemoSeeder)
```

`DemoSeeder` crea los siguientes datos ficticios:

- La clínica, con un RUC ficticio de dígito verificador válido.
- El horario general: mañana y tarde de lunes a viernes, y sábado por la mañana.
- Tres sucursales:
    - Central: sede principal, hereda el horario de la clínica.
    - Miraflores: tiene horario propio.
    - Norte: inactiva.
- Cinco cuentas `@demo.test`:
    - Administración: acceso a todas las sucursales.
    - Recepción: una sucursal.
    - Odontología: dos sucursales y un último acceso registrado.
    - Una invitación pendiente.
    - Una cuenta desactivada.

Al terminar, el seeder imprime **una vez** la contraseña aleatoria de las cuentas activas. No se guarda en ningún archivo.

- **Módulos de administración** (clínica, sucursales, usuarios): añade `admin@demo.test` a `SYSTEM_ADMIN_EMAILS` en `.env`. Es la regla transitoria del ADR 0007.
- **Restricciones:** el seeder se niega a ejecutarse fuera de los entornos `local` o `testing`, o si ya hay clínica, sucursales o cuentas de demostración. Volver a cargarlo exige vaciar la base, y eso es una operación destructiva que requiere autorización expresa.
- **Servidor:** `php artisan dev` (en este equipo se usa `$env:SERVER_PORT='8010'`, porque otros proyectos ocupan los puertos 8000 a 8024) y Vite en el 5173.

## Props compartidas (todas las páginas)

Definidas en `app/Http/Middleware/HandleInertiaRequests.php` y tipadas en `resources/js/types/global.d.ts`:

| Prop            | Tipo                    | Contenido                                                                                                                     |
| --------------- | ----------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `name`          | `string`                | Nombre comercial de la clínica o `APP_NAME`.                                                                                  |
| `clinic`        | `ClinicSummary`         | `configured` y `logoUrl`.                                                                                                     |
| `auth`          | `Auth`                  | `user` (id, name, email, email_verified_at; `null` para invitados) y `can` (`manageClinic`, `manageBranches`, `manageUsers`). |
| `branchContext` | `BranchContext \| null` | Sucursal activa y sucursales accesibles. `null` para invitados.                                                               |
| `regional`      | `Regional`              | `locale`, `timezone`, `currency` y `currencySymbol`. Úsala siempre a través de `useRegionalFormat()`.                         |
| `sidebarOpen`   | `boolean`               | Estado inicial del sidebar.                                                                                                   |

Además, `flash.toast` (`{ type, message }`) para los avisos. El layout los muestra solo.

## Contrato de cada página

La tabla se divide por áreas. Las rutas están en `routes/web.php` y `routes/settings.php`. Las de autenticación vienen de Fortify. Las validaciones están en el Form Request indicado, y sus claves son las claves de `errors`.

### Administración

| Página (`pages/…`) | Ruta (nombre)                       | Props                                                                                                                                                                          | Acciones (ruta → Form Request)                                                                                                                                                                                                                              | Permiso                                |
| ------------------ | ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------- |
| `dashboard/index`  | `dashboard`                         | `system`: `{ environment, emailVerified, twoFactorEnabled }`.<br>`branches`: `{ active, total, main }`.                                                                        | —                                                                                                                                                                                                                                                           | Usuario autenticado y verificado       |
| `clinic/edit`      | `clinic.edit`                       | `clinicData: ClinicData \| null`, `hasLogo`, `updatedAt`, `canUpdate`, `schedule: ScheduleInterval[]` y `regionalSettings` (país, zona, moneda y formatos; solo para mostrar). | `clinic.update` → `Clinic/UpdateClinicRequest` (multipart: `logo`, `remove_logo`).<br>`clinic.schedule.update` → `Clinic/UpdateClinicScheduleRequest`.                                                                                                      | Ver: autenticado. Editar: `canUpdate`  |
| `branches/index`   | `branches.index`                    | `branches: BranchListItem[]` y `canCreate`.                                                                                                                                    | —                                                                                                                                                                                                                                                           | `auth.can.manageBranches` para el menú |
| `branches/form`    | `branches.create` y `branches.show` | `branch: BranchDetail \| null`, `schedule`, `clinicSchedule`, `otherBranches: BranchOption[]`, `canUpdate`, `canChangeStatus` e `isFirstBranch`.                               | `branches.store` y `branches.update` → `Branch/SaveBranchRequest` (los tramos del horario van en el orden de cada día).<br>`branches.status.update` → `Branch/UpdateBranchStatusRequest`.<br>`branches.schedule.copy` → `Branch/CopyBranchScheduleRequest`. | `canUpdate` y `canChangeStatus`        |
| `users/index`      | `users.index`                       | `users: ManagedUserListItem[]`.                                                                                                                                                | —                                                                                                                                                                                                                                                           | `auth.can.manageUsers` (403 si no)     |
| `users/form`       | `users.create` y `users.show`       | `user: ManagedUserDetail \| null`, `branches` (`{ id, code, name, is_active }[]`), `canChangeStatus` y `canResendInvitation`.                                                  | `users.store` y `users.update` → `User/SaveUserRequest` (`branch_access`: `all` o `selected`, más `branch_ids[]`).<br>`users.status.update` → `User/UpdateUserStatusRequest`.<br>`users.invitation.store` (reenviar invitación).                            | `auth.can.manageUsers`                 |

### Cuenta y acceso

| Página (`pages/…`)          | Ruta (nombre)                                                      | Props                                                                                                                                                    | Acciones (ruta → Form Request)                                                                                                  | Permiso                         |
| --------------------------- | ------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- | ------------------------------- |
| `settings/profile`          | `profile.edit`                                                     | `mustVerifyEmail` y `status`.                                                                                                                            | `profile.update` → `Settings/ProfileUpdateRequest`.                                                                             | Autenticado                     |
| `settings/security`         | `security.edit`                                                    | `canManageTwoFactor`, `canManagePasskeys`, `passkeys: Passkey[]`, `passwordRules`, `twoFactorEnabled` y `requiresConfirmation`.                          | `user-password.update` → `Settings/PasswordUpdateRequest`. Doble factor y llaves de acceso con las rutas de Fortify y Passkeys. | Pide confirmar la contraseña    |
| `settings/appearance`       | `appearance.edit`                                                  | —                                                                                                                                                        | Solo en el cliente (`use-appearance`).                                                                                          | Autenticado                     |
| `public/*`                  | `home`, `public.about`, `public.treatments` y `public.specialists` | **En desarrollo** (sitio público). Su contrato se documenta en `docs/modules/public-website.md` y `resources/js/types/public-site.ts` cuando se integre. | —                                                                                                                               | Público                         |
| `auth/login`                | `login`                                                            | `canResetPassword` y `status`.                                                                                                                           | `login.store` (Fortify) e inicio con llave de acceso.                                                                           | Invitados. Sin registro público |
| `auth/forgot-password`      | `password.request`                                                 | `status`.                                                                                                                                                | `password.email`. El mensaje es genérico, para no revelar qué cuentas existen.                                                  | Invitados                       |
| `auth/reset-password`       | `password.reset`                                                   | `email`, `token` y `passwordRules`.                                                                                                                      | `password.update`.                                                                                                              | Invitados                       |
| `auth/verify-email`         | `verification.notice`                                              | `status`.                                                                                                                                                | `verification.send`.                                                                                                            | Autenticado sin verificar       |
| `auth/two-factor-challenge` | `two-factor.login`                                                 | —                                                                                                                                                        | `two-factor.login.store` (`code` o `recovery_code`).                                                                            | En pleno inicio de sesión       |
| `auth/confirm-password`     | `password.confirm`                                                 | —                                                                                                                                                        | `password.confirm.store`.                                                                                                       | Autenticado                     |
| `auth/accept-invitation`    | `invitation.show`                                                  | `token`, `email` y `passwordRules`.                                                                                                                      | `invitation.store` → `Auth/AcceptInvitationRequest` (`token`, `email`, `password`, `password_confirmation`).                    | Invitados                       |

### Otras pantallas

- **`error`:** se renderiza para 403, 404, 429, 500 (solo sin `APP_DEBUG`) y 503 (ver `AppServiceProvider`). Su prop es `status`. Un 419 (sesión vencida) no muestra esta página: vuelve atrás con un aviso.
- **Selector de sucursal:** no es una página. Usa `current-branch.update` (`PUT /sucursal-activa`, `branch_id`) desde `components/shared/branch-switcher.tsx`.

Cuando el backend agrega o cambia una página, actualiza esta tabla en el mismo cambio.

## Prototipos visuales

`docs/Proyecto_Odontologico_Completo/` (documento maestro v1.5, si está en tu copia) incluye prototipos esquemáticos:

- `mockup-agenda.png`
- `mockup-paciente.png`
- `mockup-portal.png`
- `mockup-sucursales.png`
- `dashboard.png`
- `odontograma.png`
- `periodontograma.png`

También incluye la sección 6 de `PROJECT.md` (diseño de interfaces). Sirven de guía de estructura y contenido. Los colores y el contraste los fijan los tokens de `resources/css/app.css`, con algunos valores ajustados respecto de la paleta propuesta para cumplir WCAG AA (ver `docs/architecture/frontend.md`).
