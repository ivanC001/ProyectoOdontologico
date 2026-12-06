# Módulo 02 — Sucursales

## Objetivo

Registrar la sede principal y las sucursales de la clínica, con su estado y su horario de atención, incluido el primer caso de **configuración heredable y copiable** que pide la especificación.

## Alcance

**Incluido**

- Sucursales: código único, nombre único (sin distinguir mayúsculas), dirección, ubigeo, teléfono y correo.
- **Sede principal:** la primera sucursal lo es automáticamente. Para cambiarla hay que designar otra; la anterior deja de serlo en la misma transacción.
- **Estado:** activar y desactivar, **sin borrado**. Las operaciones futuras referenciarán las sucursales. La sede principal no se puede desactivar.
- **Horario de atención:**
    - Horario general de la clínica (en la pantalla Clínica).
    - Cada sucursal **hereda** el horario general o define uno **propio**.
    - Hasta 4 tramos por día (turnos partidos).
    - **Copiar el horario de otra sucursal.** Solo se copia el horario: nunca pacientes, historias clínicas, citas, usuarios, existencias, saldos ni credenciales.
- Pantalla **Sucursales** (listado y ficha), habilitada en el sidebar, e indicadores reales en el dashboard.

**Excluido**

- **Selector de sucursal en el header y asignación de usuarios a sucursales (`branch_user`):** van con el módulo de usuarios. El header lo indica como "próximamente".
- Páginas públicas por sucursal y catálogo de ubigeos INEI.
- Otras configuraciones por sucursal: se añadirán cuando un módulo las necesite, con la misma precedencia sistema → clínica → sucursal → usuario.

## Modelo de datos

| Tabla            | Detalle                                                                                                                                                                                                                                                                                                                                                              |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `branches`       | `code` único (`CHECK ^[A-Z0-9][A-Z0-9-]{0,9}$`), índice único en `lower(name)`, `is_main` con índice único **parcial** (`WHERE is_main`: como máximo una sede principal), `CHECK (NOT is_main OR is_active)`, `CHECK` de ubigeo, `uses_clinic_schedule`, `created_by` y `updated_by` (`SET NULL`). Sin `clinic_id`: el sistema gestiona una sola clínica (ADR 0001). |
| `business_hours` | `branch_id` nulo = horario general de la clínica. `weekday` ISO 1–7 (`CHECK`), `opens_at` y `closes_at` de tipo `TIME` (hora civil local, sin fecha), `CHECK closes_at > opens_at`, único `(branch_id, weekday, opens_at) NULLS NOT DISTINCT`. Los cruces entre tramos se validan en la aplicación. `ON DELETE CASCADE` desde `branches`.                            |

## Implementación

| Pieza         | Archivo                                                                                                                                                                                                                                                                   |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Modelos       | `app/Models/Branch.php` (`effectiveBusinessHours()`, `scopeActive`), `app/Models/BusinessHour.php` (`scopeClinicGeneral`)                                                                                                                                                 |
| Autorización  | `app/Policies/BranchPolicy.php`, con permisos `branches.*` desde el módulo 04 ([ADR 0009](../decisions/0009-roles-and-permissions.md)): editar una sucursal se puede conceder solo en ella; designar la principal exige el permiso global (`designateMain`).              |
| Validación    | `app/Http/Requests/Branch/{SaveBranchRequest,UpdateBranchStatusRequest,CopyBranchScheduleRequest}.php`, `app/Http/Requests/Clinic/UpdateClinicScheduleRequest.php`, `app/Concerns/{ValidatesWeeklySchedule,ContactValidationRules}.php`, `app/Support/WeeklySchedule.php` |
| Acciones      | `app/Actions/Branch/{SaveBranch,ChangeBranchStatus,CopyBranchSchedule}.php`, `app/Actions/Schedule/ReplaceBusinessHours.php`                                                                                                                                              |
| Controladores | `app/Http/Controllers/Branch/{BranchController,BranchStatusController,BranchScheduleCopyController}.php`, `app/Http/Controllers/Clinic/ClinicScheduleController.php`                                                                                                      |
| Rutas         | `GET /sucursales`, `GET /sucursales/crear`, `POST /sucursales`, `GET/PUT /sucursales/{id}`, `PATCH /sucursales/{id}/estado`, `POST /sucursales/{id}/horario/copiar` y `PUT /clinica/horario` (todas con `auth` y `verified`)                                              |
| Frontend      | `pages/branches/{index,form}.tsx`, `components/shared/{weekly-schedule-editor,schedule-summary,confirm-dialog}.tsx`, `components/ui/table.tsx` (shadcn/ui), `lib/schedule.ts`, sección de horario en `pages/clinic/edit.tsx` y el dashboard                               |

## Reglas de negocio

- **Copiar el horario:** el destino queda con la misma configuración que el origen. Si el origen hereda el horario general, el destino también lo hereda; si tiene horario propio, se copian sus tramos. El origen no se modifica.
- **Volver al horario general** elimina los tramos propios de la sucursal (sin datos obsoletos).
- **Horario general vacío:** todos los días quedan "Cerrado".
- **Trazabilidad:** `created_by`, `updated_by` y logs técnicos con usuario, sucursal y **nombres** de los campos modificados (sin valores).

## Pruebas

- `tests/Feature/Branch/BranchManagementTest.php`: middleware, solo lectura para el personal, 403 para quien no es administrador, sede principal automática, transferencia de la sede principal, imposibilidad de dejar la clínica sin sede principal, activar y desactivar (sede principal protegida), normalización y unicidad de código y nombre sin distinguir mayúsculas, validaciones, restricciones de PostgreSQL y cifras del dashboard.
- `tests/Feature/Branch/BusinessHoursTest.php`: horario general con turnos partidos, permisos, horario vacío, validaciones (cierre antes de apertura, cruces, día, formato y máximo por día), herencia, horario propio y vuelta al general, copia (también desde una sucursal que hereda), copia hacia sí misma rechazada, props de la ficha y `CHECK` de la base.
- **Verificación en el navegador** (DOM y consola; panel oculto, sin capturas): estado vacío; horario general (agregar tramos, copiar a martes–viernes, guardar); alta de la primera sucursal (sede principal y herencia); alta con horario propio; copia de horario con diálogo de confirmación; desactivación; listado en escritorio y en móvil (375 px, la tabla se desplaza sin desbordar la página); dashboard.
    - Se encontraron y corrigieron dos fallos: un número que faltaba en el estado del dashboard y los campos que no mostraban los valores normalizados por el servidor tras guardar.

## Criterios de aceptación

| Criterio                                                              | Estado                                      |
| --------------------------------------------------------------------- | ------------------------------------------- |
| Registrar, editar, activar y desactivar sucursales (sin borrado)      | ✅                                          |
| Una única sede principal, siempre activa (aplicación y base de datos) | ✅                                          |
| Horario general heredable por las sucursales                          | ✅                                          |
| Horario propio por sucursal, con turnos partidos                      | ✅                                          |
| Copiar el horario de otra sucursal sin copiar otros datos             | ✅                                          |
| Quien no es administrador solo consulta; el backend responde 403      | ✅                                          |
| Interfaz en español, accesible y responsive                           | ✅ (revisión visual con capturas pendiente) |
| Pruebas, Pint, Larastan, TypeScript, lint y build                     | ✅                                          |

## Riesgos y trabajo pendiente

- ~~Autorización transitoria (`SYSTEM_ADMIN_EMAILS`)~~: reemplazada por roles y permisos en el módulo 04.
- ~~`branch_user` y el selector de sucursal~~: llegaron con el módulo 03.
- Los cruces de horario se validan en la aplicación, no en la base (una restricción `EXCLUDE` requeriría `btree_gist`).
- Catálogo de ubigeos pendiente.
