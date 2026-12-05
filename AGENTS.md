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
- `SYSTEM_ADMIN_EMAILS` (trait `IdentifiesSystemAdministrators`) es una autorización **transitoria** solo para los módulos de administración (clínica, sucursales, usuarios); los módulos operativos y clínicos no deben usarla (ADR 0007).
- No usar datos clínicos ni personales reales en pruebas, seeders o demostraciones.
- No versionar secretos (`.env`, `.env.testing`, `.postgres/` están excluidos).
- Instantes en UTC (`timestamptz`); fechas civiles como `DATE`; importes con `NUMERIC`, nunca `FLOAT`.
- No ejecutar operaciones destructivas (`migrate:fresh`, `db:wipe`, borrados masivos, `git reset --hard`, push) sin autorización expresa.
- Las pruebas solo corren contra una base cuyo nombre termina en `_testing` (lo exige `tests/TestCase.php`).

## Sucursales

- Toda operación (cita, atención, pago, caja, inventario) debe registrar la sucursal responsable usando `App\Services\BranchAccess::current()` y validar el acceso con `canAccess()`.

## Forma de trabajo

- Corregir propuestas técnicas incorrectas explicando el motivo y una alternativa.
- No modificar módulos ajenos al alcance de la tarea.
- No comenzar el siguiente módulo sin verificar y aprobar el actual.
- Documentar cambios y decisiones (`docs/`); informar errores, riesgos y limitaciones.
- **No declarar pruebas exitosas si no fueron ejecutadas.**
- Interfaz y mensajes en español; código (clases, métodos, variables, tablas, columnas) en inglés.
