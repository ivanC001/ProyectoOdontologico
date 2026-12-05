# 0003. PostgreSQL como motor único

- **Estado:** Aceptada (05/12/2026)

## Contexto

El sistema manejará datos clínicos y financieros que requieren integridad referencial, transacciones, restricciones de dominio, tipos exactos para dinero e instantes con zona horaria.

## Decisión

PostgreSQL para desarrollo, pruebas y producción (driver oficial `pgsql`). Las pruebas que dependen del motor corren sobre PostgreSQL, no sobre SQLite. Versión de desarrollo: **17.11** (decisión del usuario; la 19.0 era la última estable, pero se publicó hacía dos semanas). Antes de producción se evaluará pasar a 19.x.

Convenciones clave: `timestamptz` en UTC para instantes, `DATE` para fechas civiles, `NUMERIC` para importes, `CHECK` y `UNIQUE` para reglas de dominio, `JSONB` solo cuando se justifique y collation ICU `es-PE`.

## Alternativas consideradas

- **MySQL/MariaDB:** viable, pero con menos expresividad (CHECK, tipos, índices parciales, `timestamptz`).
- **SQLite:** válido para prototipos; no representa el comportamiento de producción. Se descartó también para las pruebas.

## Consecuencias

- Las comparaciones de texto distinguen mayúsculas: los correos se normalizan a minúsculas antes de guardarlos (Fortify las aplica al iniciar sesión).
- Las pruebas requieren un servidor PostgreSQL (local o en CI).
- Usuarios separados por entorno y sin superusuario (ver `docs/architecture/database.md`).
