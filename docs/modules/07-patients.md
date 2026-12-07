# Módulo 07 — Pacientes

## Origen

Pedido del usuario del 06/12/2026: alcance completo, con backend y vistas de Claude Code ([ADR 0013](../decisions/0013-patients.md)). El documento de identidad es opcional.

## Alcance implementado

- **Registro único de la clínica:** listado paginado con búsqueda por código, documento, nombre (sin distinguir tildes ni mayúsculas) o teléfono. Muestra los registros vigentes o los fusionados.
- **Ficha:**
    - Código único `P-000001`, nombres, apellido paterno y materno, fecha de nacimiento, edad, sexo opcional, teléfono, correo, dirección, referencia y ubigeo.
    - Sucursal de registro. Aviso de menor de edad (menos de 18 años, por la fecha de Lima) sin representante.
- **Documentos:** DNI, carné de extranjería y pasaporte; uno por tipo, un principal y nunca de otro paciente.
- **Contactos:** hasta cinco personas, marcadas o no como contacto de emergencia.
- **Representantes:** hasta cuatro, con relación (madre, padre, tutor legal u otro), documento opcional y un teléfono o correo. Hay uno principal.
- **Foto opcional**, privada.
- **Preferencias:** sucursal y canal de contacto preferidos, recordatorios, consentimiento comercial con fecha y observaciones. No se envía nada desde este módulo.
- **Duplicados y fusión:** aviso de posibles duplicados al registrar, lista de parecidos en la ficha y fusión manual con comparación, motivo y confirmación.

## Datos y reglas

- **`patients`:**
    - Código de la secuencia `patient_code_seq`, con `CHECK` de formato.
    - `search_name` generado por PostgreSQL (minúsculas, sin tildes).
    - `birth_date` es `DATE` (desde 1900; la validación impide fechas futuras).
    - `CHECK` de sexo, ubigeo y nombres no vacíos.
    - `registered_branch_id`, autores, `merged_into_id` y `merged_at`, con `CHECK` de coherencia (nunca fusionado en sí mismo).
- **`patient_identifiers`:**
    - `UNIQUE (type, number)` y `UNIQUE (patient_id, type)`.
    - Índice único parcial para un solo principal.
    - `CHECK` de tipo y formato.
- **`patient_contacts`** y **`patient_guardians`:** el documento del representante sigue los mismos formatos, pero no es único. Hay un índice único parcial para un solo representante principal.
- **`patient_preferences`:** una fila por paciente, creada al guardar por primera vez. `CHECK` del canal y de `accepts_marketing = (marketing_consent_at IS NOT NULL)`.
- **`patient_merge_records`:** el duplicado (único), el conservado, la sucursal, el autor, el motivo, `moved` (ids de las filas movidas) y `filled` (campos completados). Solo se insertan filas.

Las fichas no se borran. Los documentos, contactos y representantes sí se pueden eliminar para corregir errores, y la acción queda en la auditoría. Cuando se elimina el principal, el más antiguo pasa a serlo. Los cambios del principal se serializan con un bloqueo de la fila del paciente.

### Duplicados

Un registro vigente es "parecido" si coincide en alguno de estos casos:

- El nombre completo.
- La fecha de nacimiento, el apellido paterno y el primer nombre.
- El teléfono (últimos 9 dígitos) o el correo, y el primer nombre.

Siempre se ignoran tildes y mayúsculas. Al registrar, si hay parecidos, el backend responde con el error `confirm_duplicates` y la lista en `flash.possibleDuplicates`. Para registrar de todos modos, se reenvía con la casilla marcada. Un documento ya registrado no es un aviso sino un error: indica el código del otro paciente.

### Fusión

Ver el ADR 0013. En resumen:

- El registro conservado recibe los documentos, contactos, representantes y, si no tenía, las preferencias.
- Completa sus campos de contacto vacíos con los del duplicado.
- Su nombre y fecha de nacimiento no cambian.
- El duplicado queda de solo lectura, con un enlace al conservado.
- Se rechaza si ambos tienen un documento del mismo tipo.
- No se puede deshacer desde el sistema.

## Autorización (módulo 04)

| Permiso           | Alcance               | Acceso                                                                                              |
| ----------------- | --------------------- | --------------------------------------------------------------------------------------------------- |
| `patients.view`   | Global o por sucursal | Listado y fichas de todos los pacientes (identificación, contacto, representantes, preferencias).   |
| `patients.manage` | Global o por sucursal | Incluye ver: registrar y editar fichas, documentos, contactos, representantes, foto y preferencias. |
| `patients.merge`  | Solo global           | Ver posibles duplicados y fusionar.                                                                 |

- Tener el permiso en cualquier sucursal accesible alcanza a todo el registro, que es compartido.
- Los cambios se registran en la sucursal activa, donde hay que tener `patients.manage`. Si no se tiene, el error es `branch` y la vista avisa que hay que cambiar de sucursal.
- Las fichas fusionadas son de solo lectura para todos.
- Estos permisos no dan acceso a datos clínicos.

**Matriz inicial** (migración `2026_12_08_000007`; requiere la revisión del usuario):

| Rol                                                                   | Permisos de pacientes                                  |
| --------------------------------------------------------------------- | ------------------------------------------------------ |
| Propietario y Administrador general                                   | `patients.view`, `patients.manage` y `patients.merge`. |
| Administrador de sede y Recepcionista                                 | `patients.view` y `patients.manage`.                   |
| Director clínico, Odontólogo, Especialista, Asistente dental y Cajero | `patients.view`.                                       |
| Superadministrador técnico, Contador, Almacenero, Marketing y Auditor | Ninguno.                                               |

## Auditoría

Eventos `patients.*` con el paciente como sujeto (el visor muestra su código, no su nombre) y la sucursal activa:

- Registro y edición (solo los nombres de los campos cambiados).
- Documento guardado o eliminado (solo el tipo).
- Contacto y representante guardado o eliminado (ids, relación y marcas).
- Preferencias (valores de canal, sucursal y casillas; las observaciones solo como "cambiadas").
- Foto agregada, reemplazada o quitada.
- Fusión (códigos, ids y cantidades).

Nunca se guardan nombres, números de documento, teléfonos, correos, direcciones ni observaciones.

## Uso local

```powershell
php artisan migrate
php artisan db:seed   # sobre una base vacía: incluye pacientes ficticios
```

`DemoSeeder` crea nueve pacientes ficticios:

- Adultos con DNI `00000000`, pasaporte o carné `DEMO…`.
- Dos menores: uno con representante y otro sin él.
- Un par de posibles duplicados (José y Jose Prueba).
- Un registro ya fusionado.

Los teléfonos son `(01) 000 …` y los correos, `@demo.test`. Para probar la fusión, entra con `admin@demo.test`, abre a José Prueba y usa "Comparar y fusionar".

## Archivos principales

- **Migraciones:** `2026_12_08_000001` a `000006` (tablas) y `000007` (permisos).
- **Modelos:** `Patient`, `PatientIdentifier`, `PatientContact`, `PatientGuardian`, `PatientPreference` y `PatientMergeRecord`. Fábrica: `PatientFactory`.
- **Backend:**
    - Controladores en `app/Http/Controllers/Patients/` y Form Requests en `app/Http/Requests/Patients/`.
    - Actions en `app/Actions/Patients/`: `SavePatient`, documentos, contactos, representantes, preferencias, foto, `FindPossibleDuplicates` y `MergePatients`.
    - `PatientPolicy` y la regla `IdentityDocumentNumber`.
    - Rutas en `routes/patients.php` y disco `patients` en `config/filesystems.php`.
- **Frontend:**
    - Páginas `resources/js/pages/patients/{index,form,merge}.tsx` y componentes en `resources/js/components/patients/`.
    - Contrato en `resources/js/types/patients.ts`, más `flash.possibleDuplicates` en `types/global.d.ts`.
- **Compartidos:** `auth.can.viewPatients`, la entrada Pacientes en `navigation.ts`, el alias `patient` del morph map y los permisos y eventos en los enums del 04.

## Pruebas

`tests/Feature/Patients/PatientsModuleTest.php` cubre:

- Denegación sin permiso, también para roles administrativos.
- Registro en la sucursal activa, con normalización y auditoría sin datos personales.
- Validaciones de nombres, fecha, documentos, sexo y ubigeo.
- Posibles duplicados (sin tildes, por fecha, por teléfono; los hermanos no se marcan) y su confirmación.
- Solo lectura para los roles clínicos y el cajero.
- La sucursal activa sin permiso.
- La búsqueda.
- Documentos: uno por tipo, el principal, el de otro paciente y `scopeBindings`.
- Contactos y representantes con sus límites, y el menor de edad.
- Preferencias y consentimiento.
- Foto privada: tipos, cabeceras, reemplazo y borrado.
- Fusión: permiso global, lo que se mueve y completa, el duplicado de solo lectura y los conflictos.
- Restricciones de PostgreSQL.

`PredefinedRolesTest`, `PermissionTest`, `RoleAssignmentTest`, `RoleManagementTest` y `DemoSeederTest` se actualizaron para la nueva matriz.

## Pendiente y límites

- **Para el usuario:** revisar la matriz de permisos.
- **Fusión:** no se puede deshacer, y los futuros módulos con `patient_id` deben sumarse a `MergePatients`.
- **No implementado:**
    - Catálogo de ubigeos (se valida solo el formato, igual que en sucursales).
    - País del pasaporte.
    - Vínculo entre un representante y otra ficha de paciente (el portal del paciente, módulo 21, validará la representación).
- **Odontólogos:** la restricción a "pacientes asignados" se aplicará a la historia clínica (módulo 09).
