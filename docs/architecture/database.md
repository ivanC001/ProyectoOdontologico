# Base de datos

## Motor

PostgreSQL 17.11 en desarrollo y pruebas ([ADR 0003](../decisions/0003-postgresql.md)). La última versión estable publicada es la 19.0 (19/11/2026); se decidió desarrollar sobre la 17 (soporte hasta noviembre de 2029) y evaluar la migración antes de producción. Como aún no hay datos, el cambio de versión no tiene costo de migración.

## Servidor local del proyecto

[ADR 0006](../decisions/0006-local-postgres-cluster.md). `database/postgres/local-server.ps1` crea y opera un clúster propio:

| Acción                             | Comando                                      |
| ---------------------------------- | -------------------------------------------- |
| Crear clúster, usuarios y bases    | `.\database\postgres\local-server.ps1 init`  |
| Iniciar (tras reiniciar el equipo) | `.\database\postgres\local-server.ps1 start` |
| Detener / estado                   | `... stop` / `... status`                    |

- Datos en `.postgres/data` (no versionado), solo escucha en `127.0.0.1:5433`, `timezone = 'UTC'`.
- Collation **ICU `es-PE`** (orden alfabético correcto en español, idéntico en Windows y Linux).
- La contraseña del superusuario del clúster se genera al azar en `.postgres/superuser.password` y **la aplicación no la usa**.

Alternativa con una instalación existente: `.\database\postgres\setup-local.ps1 -Port 5432` (pide la contraseña del superusuario).

## Usuarios y privilegios (mínimo privilegio)

| Usuario            | Base                  | Privilegios                                                                        |
| ------------------ | --------------------- | ---------------------------------------------------------------------------------- |
| `odontologia_dev`  | `odontologia`         | Dueño de la base. `NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS`. |
| `odontologia_test` | `odontologia_testing` | Igual, solo en la base de pruebas.                                                 |

`CONNECT` y `TEMPORARY` están revocados a `PUBLIC`: cada usuario solo puede entrar a su propia base. Verificado: `odontologia_dev` no puede conectarse a `odontologia_testing` ni crear bases. Las contraseñas viven en `.env` / `.env.testing` (no versionados).

**Permisos requeridos para migraciones:** propiedad del esquema `public` de la base (crear, alterar y eliminar tablas, índices y secuencias). En desarrollo lo tiene el usuario dueño.

### Estrategia propuesta para producción

- `odontologia_owner` (NOLOGIN): dueño de la base y de los objetos.
- `odontologia_migrator`: miembro de `odontologia_owner`, usado **solo** para ejecutar migraciones durante el despliegue.
- `odontologia_app`: usuario de la aplicación con `SELECT, INSERT, UPDATE, DELETE` sobre tablas y `USAGE, SELECT` sobre secuencias (`ALTER DEFAULT PRIVILEGES` para objetos futuros), sin DDL.
- **Auditoría solo de inserción:** después de otorgar los privilegios generales, `REVOKE UPDATE, DELETE, TRUNCATE ON audit_logs FROM odontologia_app;`. Los triggers de `audit_logs` son una defensa adicional, porque el dueño de la tabla podría desactivarlos (ADR 0010).
- Conexión con TLS (`DB_SSLMODE=require` o superior), sin exposición pública del puerto y contraseñas únicas por entorno.

## Pruebas

- `phpunit.xml` fuerza `DB_CONNECTION=pgsql` y `DB_DATABASE=odontologia_testing`; usuario y contraseña se leen de `.env.testing`.
- `tests/TestCase.php` aborta si la base no es PostgreSQL o su nombre no termina en `_testing`. La comprobación se ejecuta **antes** de `RefreshDatabase`, de modo que una mala configuración nunca puede borrar la base de desarrollo.
- `DB::prohibitDestructiveCommands()` bloquea `migrate:fresh`, `db:wipe`, etc. en producción.

## Migraciones iniciales ejecutadas

`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `passkeys` (+ columnas de doble factor en `users`) y la tabla `migrations`. **Módulo 01:** `clinics` (registro único con `singleton` único y `CHECK`, `CHECK` de formato de RUC y ubigeo, `updated_by` → `users` con `ON DELETE SET NULL`). Las columnas de instantes son `timestamptz`; las tablas de colas del framework usan enteros Unix por diseño.

**Módulo 02:** `branches` (código único con `CHECK`, nombre único sin distinguir mayúsculas, índice único parcial para una sola sede principal, `CHECK (NOT is_main OR is_active)`; sin borrado, solo activación) y `business_hours` (`branch_id` nulo = horario general de la clínica; `TIME` para horas civiles; `CHECK` de día y rango; único `NULLS NOT DISTINCT`). Ver `docs/modules/02-branches.md`.

**Módulo 03:** `users` + `is_active`, `all_branches`, `last_login_at` (`timestamptz`) y `created_by`; `branch_user` (PK compuesta, `CASCADE`); broker `invitations` (48 h) sobre `password_reset_tokens`. Ver `docs/modules/03-users.md`.

**Módulo 04:** `roles` (`key` único y nulo para los personalizados, nombre único sin distinguir mayúsculas, `CHECK` de formato y no vacío); `role_permissions` (PK `role_id, permission`, `CHECK` de formato `modulo.accion`; sin tabla `permissions`, el catálogo es `App\Enums\Permission`); `role_assignments` (`branch_id` nulo = global, único `NULLS NOT DISTINCT`, `role_id` con `RESTRICT`); `audit_logs` (`jsonb` para valores, `inet`, `uuid`, claves foráneas con `RESTRICT`, triggers que rechazan UPDATE, DELETE y TRUNCATE); y una migración de datos con los 14 roles predeterminados. Ver `docs/modules/04-roles-permissions.md`.

**Módulo 05:** `employees` (documento único por tipo y número, cuenta opcional y única, fechas civiles `DATE`, `CHECK` de tipo de documento y de fechas), `branch_employee`, `professionals` (COP único como texto), `specialties` (nombre único sin distinguir mayúsculas) y `professional_specialty`, `professional_schedules` (`TIME`, `CHECK` de día y rango), `employee_absences` (`timestamptz`, `CHECK` de rango y tipo, cancelación sin borrado), `employee_documents` (ruta privada, archivo sin borrado) y `professional_commissions` (`NUMERIC(5,2)` entre 0 y 100, vigencia con `DATE`). Claves foráneas con `RESTRICT`. Una migración de datos concede los permisos `staff.*` a los roles predeterminados. Ver `docs/modules/05-staff.md`.

**Módulo 06:** extensión `btree_gist`; `dental_rooms` (código único por sucursal con `CHECK` de formato, nombre único por sucursal sin distinguir mayúsculas), `dental_chairs` (código único por consultorio), `equipment` (código único por sucursal, consultorio opcional, `CHECK` de tipo), `resource_blocks` (`timestamptz`, tres claves foráneas explícitas con `CHECK num_nonnulls(...) = 1`, `CHECK` de rango y tipo, cancelación sin borrado y una restricción `EXCLUDE USING gist` por recurso que impide dos bloqueos activos solapados en `[inicio, fin)`) y `maintenance_records` (`DATE`, costo `NUMERIC(12,2)` no negativo, próxima fecha posterior o igual, sin edición). Claves foráneas con `RESTRICT`. Una migración de datos concede `resources.*` a los roles predeterminados. Ver `docs/modules/06-resources.md` y ADR 0012.

**Módulo 07:** `patients` (código de la secuencia `patient_code_seq`, propiedad de la columna; `search_name` generado con `translate(lower(...))` para buscar sin tildes; `birth_date` `DATE`; `CHECK` de formato, sexo, ubigeo, nombres y coherencia de la fusión), `patient_identifiers` (`UNIQUE (type, number)` en toda la clínica, uno por tipo y paciente, principal único con índice parcial, `CHECK` de formato por tipo), `patient_contacts`, `patient_guardians` (documento opcional con los mismos formatos, principal único), `patient_preferences` (una fila por paciente, `CHECK` de canal y del consentimiento comercial con su instante `timestamptz`) y `patient_merge_records` (`jsonb` con lo movido y lo completado; solo inserción). Claves foráneas con `RESTRICT`: los pacientes no se borran. Una migración de datos concede `patients.*` a los roles predeterminados. Ver `docs/modules/07-patients.md` y ADR 0013.

`btree_gist` es una extensión de confianza (PostgreSQL 13+): la migración la crea si el rol de la aplicación tiene `CREATE` sobre la base. Si en producción no lo tiene, un administrador de la base debe ejecutar `CREATE EXTENSION btree_gist;` antes de migrar.

## Convenciones

- Tablas en plural y `snake_case`; columnas en inglés.
- Claves primarias `bigint` por defecto; **UUID** para entidades principales cuando haya justificación (exposición en URL, integración, fusión de datos).
- Claves foráneas con integridad referencial, índices para búsquedas frecuentes, `UNIQUE` y `CHECK` para reglas de dominio.
- Operaciones de varias escrituras dentro de **transacciones**.
- `timestamptz` para instantes (en UTC: la conexión fija `timezone = UTC`) y `DATE` para fechas civiles (por ejemplo, la fecha de nacimiento).
- Importes con `NUMERIC(12,2)` (o enteros en céntimos); **nunca `FLOAT`**.
- `JSONB` solo para configuraciones flexibles justificadas.
- No crear tablas de módulos futuros por adelantado.

### Documentos peruanos (convención; los validadores se implementarán en sus módulos)

| Documento                           | Almacenamiento sugerido           | Nota                                                |
| ----------------------------------- | --------------------------------- | --------------------------------------------------- |
| Tipo de documento                   | `document_type` (enum respaldado) | DNI, CE, PASAPORTE, RUC, otros.                     |
| DNI                                 | `varchar(8)` solo dígitos         | Guardar como texto (conserva ceros a la izquierda). |
| Carné de extranjería                | `varchar(12)` alfanumérico        |                                                     |
| Pasaporte                           | `varchar(20)` alfanumérico        |                                                     |
| RUC                                 | `char(11)` solo dígitos           | Validación del dígito verificador pendiente.        |
| COP (Colegio Odontológico del Perú) | `varchar(10)`                     | Número de colegiatura del profesional.              |
| Ubigeo                              | `char(6)`                         | Código INEI de departamento, provincia y distrito.  |

Combinación `(document_type, document_number)` única donde corresponda.
