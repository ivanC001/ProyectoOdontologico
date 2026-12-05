# 0006. Servidor PostgreSQL local propio del proyecto (desarrollo)

- **Estado:** Aceptada (05/12/2026)

## Contexto

En el equipo de desarrollo ya existía un PostgreSQL 17 como servicio de Windows (puerto 5432), pero no se disponía de la contraseña de su superusuario, necesaria para crear los usuarios y bases del proyecto. El usuario indicó que, al ser desarrollo, se creara una base completa.

## Decisión

Crear con los binarios ya instalados un **clúster propio del proyecto** (`database/postgres/local-server.ps1`):

- Datos en `.postgres/data` (no versionado); solo escucha en `127.0.0.1:5433`; `timezone = 'UTC'`; collation ICU `es-PE`.
- Superusuario del clúster con contraseña aleatoria guardada en `.postgres/superuser.password`; la aplicación usa `odontologia_dev` y `odontologia_test` (sin superusuario).
- Los usuarios y las bases se crean con el mismo `setup-local.sql` que sirve para cualquier otra instalación y que también usa la CI.

## Alternativas consideradas

- **Usar el servicio existente (5432):** requiere la contraseña del superusuario. Sigue disponible con `setup-local.ps1 -Port 5432`.
- **Docker:** no estaba instalado en el equipo.
- **Usar el superusuario como usuario de la aplicación:** rechazada por mínimo privilegio.

## Consecuencias

- No es un servicio de Windows: después de reiniciar hay que ejecutar `local-server.ps1 start`.
- Un entorno reproducible y aislado de otras instalaciones de PostgreSQL del equipo.
- En producción se usará un servidor gestionado o dedicado con la estrategia de roles de `docs/architecture/database.md`.
