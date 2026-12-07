# 0012. Consultorios y equipos: bloqueos con `EXCLUDE` y claves foráneas explícitas

- **Estado:** Aceptada (06/12/2026).

## Contexto

El módulo 06 registra los consultorios, sillones y equipos de cada sucursal, sus bloqueos (mantenimiento, reparación, limpieza) y su historial de mantenimiento. La futura agenda (módulo 08) necesita saber si un recurso está disponible en un periodo. Dos bloqueos activos del mismo recurso no deben solaparse, y dos peticiones simultáneas no deben poder crearlos.

## Decisión

1. **Una tabla de bloqueos con tres claves foráneas explícitas**, no una relación polimórfica.
    - `resource_blocks` tiene `dental_room_id`, `dental_chair_id` y `equipment_id`, nulas, con `CHECK (num_nonnulls(...) = 1)`.
    - Así la base garantiza la integridad referencial (`RESTRICT`) y puede indexar cada recurso, cosa que `morphs()` no permite.
    - `maintenance_records` hace lo mismo con `dental_chair_id` y `equipment_id`.
2. **Los solapamientos los impide PostgreSQL**, no solo la validación.
    - Por cada columna, una restricción `EXCLUDE USING gist (columna WITH =, tstzrange(starts_at, ends_at, '[)') WITH &&) WHERE (columna IS NOT NULL AND cancelled_at IS NULL)`.
    - Requiere la extensión `btree_gist` (de confianza desde PostgreSQL 13), creada por la migración.
    - La Action traduce el error `23P01` (exclusion_violation) en un error de validación. No hace falta bloquear filas ni comprobar antes: la restricción resuelve también las carreras.
    - Los intervalos son `[inicio, fin)`: un bloqueo que empieza cuando otro termina es válido.
    - Un bloqueo del consultorio y otro de uno de sus sillones son recursos distintos y pueden coexistir. La disponibilidad los combina.
3. **Recursos sin borrado y mantenimientos inmutables.**
    - Consultorios, sillones y equipos solo se activan o desactivan: las citas futuras los referenciarán.
    - Cancelar un bloqueo conserva el registro (`cancelled_at`, `cancelled_by`).
    - Un mantenimiento no se edita: un error se corrige con un registro nuevo. El costo es `NUMERIC(12,2)` opcional.
4. **Permisos del catálogo del módulo 04.**
    - `resources.view` y `resources.manage` ("gestionar" incluye "ver"), concedibles por sucursal.
    - Cada operación comprueba el permiso en la sucursal del recurso y, además, `BranchAccess::canAccess()`.
    - Matriz inicial: Propietario, Administrador general y Administrador de sede, ambos; Director clínico y Recepcionista, solo ver. El Superadministrador técnico no los recibe: la administración no implica acceso operativo.
5. **Regla de disponibilidad en un servicio** (`ResourceAvailability`) para el módulo 08.
    - Un recurso está disponible en `[inicio, fin)` si está activo, su consultorio (si lo tiene) está activo y sin bloqueos, la sucursal está activa y abierta todo el periodo (mismo día local y dentro del horario efectivo) y no tiene bloqueos activos que se crucen.
    - Un equipo además debe ser reservable. Uno fijo en un consultorio sigue al consultorio.
    - El llamador autoriza antes al usuario y la sucursal.

## Consecuencias

- La base de producción necesita `btree_gist`. Si el rol de la aplicación no tiene `CREATE` sobre la base, un administrador debe crear la extensión antes de migrar (`docs/architecture/database.md`).
- Añadir otro tipo de recurso bloqueable exige una columna, ampliar el `CHECK` y una restricción `EXCLUDE` nueva. Es deliberado: pocos tipos y con integridad.
- La capacidad de un consultorio es el número de sillones activos; no se guarda.
- Los equipos no tienen alcance clínico ni de inventario: los consumibles y el stock corresponden al módulo de inventario.
