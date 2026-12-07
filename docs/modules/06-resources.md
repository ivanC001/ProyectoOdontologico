# Módulo 06 — Consultorios y sillones

## Origen

Pedido del usuario del 06/12/2026: backend y vistas por Claude Code, alcance completo (consultorios, sillones, equipos, bloqueos con fecha y hora, mantenimiento con costo opcional y regla de disponibilidad). Rama `feature/modulo-06-consultorios`. Decisiones en el [ADR 0012](../decisions/0012-rooms-and-resources.md).

## Alcance implementado

- **Consultorios** por sucursal: alta, ficha, edición y activación o desactivación. La capacidad es el número de sillones activos.
- **Sillones** dentro de un consultorio: alta, edición y estado desde la ficha del consultorio.
- **Equipos** por sucursal: tipo (imagenología, esterilización, cirugía, diagnóstico u otro), número de serie, consultorio donde está fijo (o portátil) y si se reserva en la agenda.
- **Bloqueos** de un consultorio, un sillón o un equipo: tipo (mantenimiento, reparación, limpieza u otro), periodo en hora local y motivo. Se cancelan sin borrarse.
- **Mantenimientos** de sillones y equipos: preventivo o correctivo, fecha, descripción, proveedor, costo opcional y próxima fecha. No se editan.
- **Disponibilidad** (`ResourceAvailability`) para la futura agenda.

Fuera de alcance: citas y reservas (módulo 08), inventario y consumibles, y costos contables (los costos de mantenimiento solo se registran).

## Datos y reglas

- **`dental_rooms`:** sucursal, código (mayúsculas, números y guiones; único en la sucursal), nombre (único en la sucursal sin distinguir mayúsculas), descripción, estado y autores.
- **`dental_chairs`:** consultorio, código (único en el consultorio), nombre, notas, estado y autores.
- **`equipment`:** sucursal, consultorio opcional de la misma sucursal, código (único en la sucursal), nombre, tipo, número de serie, reservable, estado, notas y autores.
- **`resource_blocks`:**
    - Exactamente un recurso (`CHECK num_nonnulls(...) = 1`) y la sucursal responsable.
    - Se introducen en hora de Lima y se guardan en UTC (`timestamptz`), como intervalos `[inicio, fin)`. El fin debe ser posterior al inicio y futuro.
    - PostgreSQL rechaza dos bloqueos activos solapados del mismo recurso (`EXCLUDE USING gist`). El error llega a la vista en `starts_at_local`.
    - Cancelar guarda `cancelled_at` y `cancelled_by`, y libera el periodo.
- **`maintenance_records`:** sillón o equipo (uno), sucursal, tipo, fecha civil (`DATE`, hoy o antes en hora de Lima), descripción, proveedor, costo `NUMERIC(12,2)` no negativo y próxima fecha (igual o posterior).

Nada se borra: los recursos se desactivan. Desactivar un consultorio no cambia el estado de sus sillones ni de sus equipos, pero los deja no disponibles.

## Autorización (módulo 04)

`DentalRoomPolicy` y `EquipmentPolicy` deniegan por defecto. Los dos permisos se pueden conceder por sucursal.

| Permiso            | Acceso                                                                                                  |
| ------------------ | ------------------------------------------------------------------------------------------------------- |
| `resources.view`   | Listados y fichas de consultorios y equipos de la sucursal.                                             |
| `resources.manage` | Incluye ver: altas, edición, estado, sillones, bloqueos, cancelaciones y mantenimientos en la sucursal. |

- Cada operación comprueba el permiso **en la sucursal del recurso** y `BranchAccess::canAccess()`.
- Al crear, la sucursal elegida debe estar entre las que el usuario gestiona (error `branch_id`).
- Los sillones usan rutas anidadas con `scopeBindings()`: un sillón de otro consultorio responde 404.
- Los listados solo aceptan sucursales donde el usuario puede ver (error `branch_id`).

**Matriz inicial** (migración `2026_12_07_021027`; requiere la revisión del usuario):

| Rol                                                        | Permisos                               |
| ---------------------------------------------------------- | -------------------------------------- |
| Propietario, Administrador general y Administrador de sede | `resources.view` y `resources.manage`. |
| Director clínico y Recepcionista                           | `resources.view`.                      |
| Superadministrador técnico, Odontólogo, Auditor y demás    | Ninguno.                               |

## Auditoría

Cada cambio queda en `audit_logs` (`AuditEvent::Resource*`) con el recurso como sujeto (`dental_room`, `dental_chair` o `equipment`) y su sucursal:

- Consultorios, sillones y equipos creados, editados o con cambio de estado (solo los campos cambiados de una lista blanca).
- Bloqueos registrados (identificador, tipo y periodo en UTC) y cancelados.
- Mantenimientos registrados (identificador, tipo y fechas; sin descripción ni costo).

El visor de auditoría muestra el nombre del recurso.

## Integración con la futura agenda

`ResourceAvailability` ofrece `isRoomAvailable()`, `isChairAvailable()` e `isEquipmentAvailable()` para un periodo `[inicio, fin)` en UTC. Un recurso está disponible si:

- Está activo, y su consultorio también.
- La sucursal está activa y abierta todo el periodo (mismo día local, dentro del horario efectivo).
- Ni el recurso ni su consultorio tienen bloqueos activos que se crucen.
- Para un equipo: además es reservable.

Los endpoints de citas deben autorizar primero con permisos del catálogo y usar después esta regla.

## Uso local

```powershell
php artisan migrate
php artisan db:seed   # sobre una base vacía: incluye consultorios y equipos ficticios
```

`DemoSeeder` crea:

- **Central:** Consultorio 1 (tres sillones, uno inactivo), Consultorio 2 y una sala de cirugía inactiva; rayos X fijo en el Consultorio 1, autoclave y cámara intraoral portátiles.
- **Miraflores:** Consultorio 1 con dos sillones y un autoclave.
- Dos bloqueos para el día siguiente (limpieza del Consultorio 2 y reparación de un sillón) y tres mantenimientos.

`admin@demo.test` gestiona todo; `recepcion@demo.test` consulta Central sin poder modificar.

## Archivos principales

- **Migraciones** `2026_12_07_021022` a `021026` (tablas) y `021027` (permisos).
- **Modelos:** `DentalRoom`, `DentalChair`, `Equipment`, `ResourceBlock` y `MaintenanceRecord`, con sus factories.
- **Backend:**
    - Form Requests en `app/Http/Requests/Resources/`, controladores en `app/Http/Controllers/Resources/` y Actions en `app/Actions/Resources/`.
    - `DentalRoomPolicy`, `EquipmentPolicy`, el concern `AuthorizesBranchResources`, `BranchAccess::accessibleBranchesWith()` y `ResourceAvailability`.
    - Rutas en `routes/resources.php`, incluidas desde `web.php`.
- **Frontend:** páginas `resources/js/pages/rooms/{index,form}.tsx` y `resources/js/pages/equipment/{index,form}.tsx`, componentes en `resources/js/components/resources/` y contrato en `resources/js/types/resources.ts`.
- **Compartidos:** `auth.can.viewResources`, entradas de Consultorios y Equipos en `navigation.ts`, permisos y eventos en los enums del 04 y el morph map.

## Pruebas

`tests/Feature/Resources/ResourcesModuleTest.php` cubre:

- Denegación a invitados y al Superadministrador técnico.
- Altas con normalización, unicidad por sucursal y por consultorio, y la sucursal fija tras crear.
- Capacidad y bloqueos vigentes del listado; filtro por sucursal.
- Rutas anidadas de sillones (404 con otro consultorio) y estado sin borrado.
- Equipos fijos solo en consultorios de su sucursal; casilla de reservable.
- Bloqueos guardados en UTC, cruces rechazados por la base, intervalos adyacentes válidos, cancelación y doble cancelación.
- Mantenimientos con fechas civiles, costo exacto, fechas futuras y montos inválidos rechazados.
- Recepcionista de solo lectura en su sucursal; Administrador de sede limitado a la suya; concesión por sucursal con un rol personalizado.
- Disponibilidad por estado, horario y bloqueos (también del consultorio).
- Filas de auditoría y su nombre en el visor.

`PredefinedRolesTest`, `PermissionTest` y `DemoSeederTest` cubren la matriz, el catálogo y los datos ficticios.
