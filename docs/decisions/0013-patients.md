# 0013. Pacientes: registro único, documentos únicos y fusión manual

- **Estado:** Aceptada (07/12/2026).

## Contexto

El módulo 07 registra a los pacientes de la clínica. El documento maestro pide un paciente único en toda la clínica (los pacientes se comparten entre sucursales), código único, documentos DNI/CE/pasaporte, contacto, dirección, contactos de emergencia, representantes y menores, foto opcional, detección de duplicados, fusión autorizada y preferencias. La fusión debe ser trazable y nunca automática.

El usuario decidió (06/12/2026):

- Alcance completo, con backend y vistas a cargo de Claude Code.
- El documento de identidad es opcional (bebés, pacientes que no lo traen).
- Recepción y administradores registran y editan. El director clínico, el odontólogo, el especialista, el asistente y el cajero solo consultan. Solo el propietario y el administrador general fusionan.

## Decisión

1. **Un solo registro por persona para toda la clínica.**
    - `patients` no pertenece a una sucursal. `registered_branch_id` guarda la sucursal responsable del registro (útil para los reportes), no limita quién lo ve.
    - El código `P-000001` sale de la secuencia `patient_code_seq` de PostgreSQL. Nunca cambia ni se reutiliza; los huecos son normales.
    - La secuencia pertenece a la columna `code` (`OWNED BY`), así que se borra con la tabla.
2. **Lo que hace único al paciente son sus documentos.**
    - `patient_identifiers` tiene `UNIQUE (type, number)` en toda la clínica, un documento por tipo y paciente, y un solo documento principal (índice único parcial).
    - Los números se guardan normalizados (mayúsculas, sin espacios ni guiones) y PostgreSQL comprueba su formato con `CHECK`: DNI de 8 dígitos, carné de 6 a 12 letras o números y pasaporte de 4 a 20.
    - No se guarda el país del pasaporte. Una coincidencia de números entre países es improbable en una sola clínica, y si ocurre se ve el código del otro paciente.
3. **Los duplicados se detectan, pero nunca se fusionan solos.**
    - `search_name` es una columna generada por PostgreSQL con el nombre completo en minúsculas y sin tildes (`translate(lower(...))`, que es inmutable). No hace falta la extensión `unaccent`.
    - Un registro parecido es uno con el mismo nombre completo, o con la misma fecha de nacimiento, apellido paterno y primer nombre, o con el mismo teléfono (últimos 9 dígitos) o correo y el mismo primer nombre. Exigir el primer nombre evita marcar a hermanos, que comparten apellido y teléfono.
    - Al registrar, si hay parecidos, el backend los envía como `flash` y pide confirmarlos (`confirm_duplicates`). En la ficha, quien puede fusionar ve los posibles duplicados.
4. **Fusión manual, autorizada y trazable.**
    - Exige `patients.merge` **global** y un motivo. Se elige qué registro se conserva.
    - Documentos, contactos y representantes pasan al registro conservado, que mantiene sus principales. Las preferencias pasan solo si el conservado no tenía. Los campos de contacto vacíos del conservado toman los del duplicado. El nombre y la fecha de nacimiento del conservado no cambian.
    - Si los dos tienen un documento del mismo tipo, la fusión se rechaza: son números distintos, lo que sugiere personas distintas.
    - El duplicado no se borra: queda con `merged_into_id` y `merged_at`, de solo lectura.
    - `patient_merge_records` guarda qué filas se movieron y qué campos se completaron. La auditoría guarda códigos, ids y nombres de campos.
    - Ambos registros se bloquean (`lockForUpdate`, en orden de id) para que dos fusiones simultáneas no se crucen.
    - **Cada módulo que agregue tablas con `patient_id` (citas, historia clínica…) debe moverlas en `MergePatients`.**
5. **Permisos del catálogo del 04.**
    - `patients.view` y `patients.manage` se pueden conceder por sucursal. Como el registro es compartido, tenerlos en cualquier sucursal accesible alcanza a todos los pacientes.
    - Los cambios se registran en la sucursal activa (`BranchAccess::current()`), donde el usuario debe tener `patients.manage`.
    - `patients.merge` solo vale con asignación global.
    - Estos permisos cubren identificación y contacto. Los datos clínicos tendrán permisos propios (módulo 09 en adelante).
6. **Datos personales fuera de la auditoría.** El visor de auditoría lo abren roles sin permisos de pacientes. Por eso se registran el código del paciente como etiqueta, los tipos de documento y los nombres de los campos cambiados, nunca nombres, números de documento, teléfonos, correos ni observaciones.
7. **Foto privada.** Se guarda en el disco `patients` (`storage/app/patients-private`) con un nombre aleatorio y solo se sirve por una ruta autorizada, con `nosniff` y `Cache-Control: no-store, private`. Admite JPEG, PNG y WebP de hasta 2 MB, nunca SVG.

## Alternativas consideradas

- **Pacientes por sucursal:** contradice el documento maestro y duplicaría personas. Se descartó.
- **Documento obligatorio:** el usuario prefirió que fuera opcional.
- **Búsqueda difusa con `pg_trgm`:** necesitaría otra extensión y un índice GIN. Con el volumen de una clínica, `LIKE` sobre `search_name` basta. Se puede añadir si el registro crece.
- **Fusión automática por documento:** prohibida por el documento maestro.
- **Deshacer la fusión:** no se implementa. `patient_merge_records` guarda lo necesario para reconstruirla a mano si hiciera falta.

## Consecuencias

- La matriz de permisos de pacientes requiere la revisión del usuario (ver `docs/modules/07-patients.md`).
- Los módulos futuros que referencien pacientes deben ampliar `MergePatients` y sus pruebas.
- La restricción del odontólogo a "pacientes asignados" del documento maestro se aplicará a la historia clínica (módulo 09), cuando existan citas y atenciones. Hoy los roles clínicos consultan los datos de identificación de todos los pacientes.
