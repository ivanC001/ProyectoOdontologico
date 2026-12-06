# Reglas permanentes para agentes de programación

Estas reglas aplican a todo agente (humano o IA) que modifique este repositorio.

## Alcance del producto

- El sistema pertenece a **una sola clínica odontológica** con **múltiples sucursales**.
- **No** implementar multi-tenancy, SaaS, multiempresa, suscripciones, marketplace ni microservicios.
- No crear `TenantContext`, `TenantMiddleware`, `OrganizationMembership`, columnas `tenant_id`/`organization_id` ni bases por sucursal.

## Stack obligatorio

- Laravel (PHP) + PostgreSQL. **No usar Go ni Rust.**
- React + TypeScript + Inertia.js + Tailwind CSS + shadcn/ui (starter kit oficial de React).
- Lint/formato frontend: Vite+ (`npm run check`). PHP: Pint y Larastan. Pruebas: Pest.

## Arquitectura

- Monolito modular siguiendo las convenciones oficiales de Laravel.
- Controllers delgados, Form Requests, Policies, Actions; Services solo con justificación.
- Sin repositorios por modelo, interfaces sin múltiples implementaciones ni clases vacías.
- No introducir dependencias innecesarias; no inventar comandos, métodos ni funcionalidades. Consultar la documentación oficial.

## Seguridad y datos

- Seguridad desde el diseño. **Validar la autorización en el backend.**
- Autorización con roles y permisos (ADR 0009): las Policies usan `$user->hasPermission(Permission::X, $sucursal)`. Cada módulo añade sus permisos a `App\Enums\Permission` y los concede a los roles predeterminados con una migración de datos propia; no crea tablas de permisos propias, no usa `Gate::before` ni condiciones del tipo `is_admin`. La administración nunca implica acceso clínico.
- Auditoría (ADR 0010): las Actions que cambian datos llaman a `App\Actions\Audit\RecordAuditEvent` dentro de su transacción, con la sucursal afectada y solo atributos de una lista blanca (nunca secretos). No se crean tablas de auditoría propias.
- No usar datos clínicos ni personales reales en pruebas, seeders o demostraciones.
- No versionar secretos (`.env`, `.env.testing`, `.postgres/` están excluidos).
- Instantes en UTC (`timestamptz`); fechas civiles como `DATE`; importes con `NUMERIC`, nunca `FLOAT`.
- No ejecutar operaciones destructivas (`migrate:fresh`, `db:wipe`, borrados masivos, `git reset --hard`, push) sin autorización expresa.
- Las pruebas solo corren contra una base cuyo nombre termina en `_testing` (lo exige `tests/TestCase.php`).

## Sucursales

- Toda operación (cita, atención, pago, caja, inventario) debe registrar la sucursal responsable usando `App\Services\BranchAccess::current()` y validar el acceso con `canAccess()`.
- `hasPermission($permiso)` sin sucursal comprueba el permiso **global**. Para recursos de una sucursal, pasa esa sucursal y comprueba además `BranchAccess::canAccess()`: una asignación global no limita por sí sola a qué sucursales accede la cuenta.

## División del trabajo entre agentes

- **Backend (Claude Code):** modelos, migraciones, rutas, controladores, Form Requests, Policies, Actions, pruebas y el contrato de datos de cada página (`resources/js/types/`, `docs/frontend/README.md`).
- **Vistas (Codex):** páginas, componentes, layouts y estilos en `resources/js` y `resources/css`.
    - **Antes de modificar esos archivos, lee [`resources/js/AGENTS.md`](resources/js/AGENTS.md).** Codex solo carga los `AGENTS.md` de los directorios entre la raíz y aquel desde el que se inicia, así que esa guía puede no cargarse sola.
    - Lo que una vista necesite del backend se pide en `docs/frontend/backend-requests.md`, no editando PHP.
- Cada agente trabaja en su propia rama. Dos agentes no editan a la vez la misma copia de trabajo: si trabajan en paralelo, cada uno usa su `git worktree` (ver `docs/frontend/README.md`).
- Datos de demostración (solo en local y sobre una base vacía): `php artisan db:seed`.

## Forma de trabajo

- Corregir propuestas técnicas incorrectas explicando el motivo y una alternativa.
- No modificar módulos ajenos al alcance de la tarea.
- No comenzar el siguiente módulo sin verificar y aprobar el actual.
- Documentar cambios y decisiones (`docs/`); informar errores, riesgos y limitaciones.
- **No declarar pruebas exitosas si no fueron ejecutadas.**
- Interfaz y mensajes en español; código (clases, métodos, variables, tablas, columnas) en inglés.
