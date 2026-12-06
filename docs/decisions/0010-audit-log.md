# 0010. Registro de auditoría de negocio, solo de inserción

- **Estado:** Aceptada (06/12/2026).

## Contexto

La arquitectura pide auditar los accesos, los cambios y las exportaciones, con actor, sucursal, recurso, fecha y resultado, y proteger esa auditoría contra alteraciones. Los módulos 01 a 03 solo escribían logs técnicos (`Log::info`) y marcaban la auditoría como pendiente. El usuario decidió que el módulo 04 audite los cambios administrativos de los módulos 01 a 04 e incluya un visor de solo lectura.

## Decisión

- **Una sola tabla, `audit_logs`, con los campos:**
    - `occurred_at` y `actor_id` (nulo en la consola).
    - `branch_id`: la sucursal **afectada** por el evento, no la de la sesión del actor.
    - `event`, del enum `App\Enums\AuditEvent`.
    - `subject_type` y `subject_id`, con el _morph map_ `user`, `branch`, `role` y `clinic`.
    - `old_values` y `new_values` en `jsonb`.
    - `ip`, `user_agent` y `request_id`.
- **Solo de inserción:**
    - Unos triggers rechazan UPDATE, DELETE y TRUNCATE.
    - Las claves foráneas usan RESTRICT y no SET NULL, porque SET NULL es un UPDATE que el trigger rechazaría. Usuarios y sucursales nunca se borran.
    - En producción, además, el rol de la aplicación no debe tener esos privilegios (`docs/architecture/database.md`). Los triggers son una defensa adicional: el dueño de la tabla podría desactivarlos.
- **Escritura:**
    - Solo a través de `App\Actions\Audit\RecordAuditEvent`, **dentro de la transacción** del cambio. Si el cambio falla, no queda registro.
    - Se guardan solo atributos de una lista blanca por modelo, los que cambiaron (`getChanges()`/`getPrevious()`) y las diferencias de listas, como sucursales o permisos. Nunca contraseñas, tokens ni secretos. Del logo solo se registra `logo_changed`.
    - El IP y el user agent se toman del `Context` oculto de Laravel (middleware `AssignRequestId`): nunca llegan a los logs técnicos. Detrás de un proxy hay que configurar los proxies de confianza.
- **Reemplaza los `Log::info`** de las Actions administrativas, para tener una sola fuente.
- **Visor:** `GET /auditoria`, con el permiso `audit.view`.
    - Paginación por cursor de 50 entradas, sin COUNT sobre una tabla que solo crece.
    - Filtros por fecha civil de Lima (convertida a límites UTC), usuario y evento.

## Alternativas consideradas

- **Paquetes de auditoría por modelo** (por ejemplo, observadores automáticos): registran todo atributo cambiado, incluidos campos sensibles, y fuera de la transacción de la Action. Se prefirió un registro explícito.
- **Seguir con los logs técnicos:** rotan cada 14 días, pueden alterarse y no deben guardar datos personales.

## Consecuencias

- **Fuera de alcance por decisión del usuario:** los eventos de acceso (inicio de sesión, intentos fallidos, 2FA, recuperación de contraseña) y los intentos denegados. Se pueden añadir con listeners de eventos sin cambiar la tabla.
- Cada módulo nuevo añade sus casos a `AuditEvent` y llama a `RecordAuditEvent` en sus Actions. No crea tablas de auditoría propias.
- Las consultas de lectura clínica (quién vio una historia) se auditarán cuando exista ese módulo.
