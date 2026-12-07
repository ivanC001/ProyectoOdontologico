# Módulo 05 — Personal y odontólogos

## Origen

Codex implementó el módulo completo (backend y vistas) en la rama `codex/vistas-modulo-05`, por encargo del usuario del 06/12/2026. A pedido del usuario, Claude Code lo adaptó al módulo 04 en la rama `feature/modulo-05-personal` ([ADR 0011](../decisions/0011-staff-module.md)):

- La autorización usa los roles y permisos del 04 (`staff.*`).
- La auditoría usa `audit_logs`.
- Los datos de demostración están en `DemoSeeder`.

## Alcance implementado

- **Personal:**
    - Listado paginado con filtros en el servidor; alta, ficha y edición; activación y desactivación.
    - Identificación, contacto, fechas laborales y vínculo opcional con una cuenta existente.
- **Profesional:** COP como texto, especialidades, sedes y horario semanal por sucursal.
- **También incluye:** ausencias y vacaciones, documentos privados y comisiones porcentuales por sucursal con vigencia.

La ficha laboral y la cuenta son independientes:

- Desactivar a una persona conserva todos sus registros. No desactiva la cuenta, no borra el profesional y no cancela citas.
- Un perfil profesional existente no se elimina desde el formulario.
- El COP registrado no certifica la habilitación profesional.

## Datos y reglas

- **`employees`:**
    - Documento único por tipo y número normalizado; nombre, cargo y contacto.
    - Cuenta opcional y única; fechas civiles en `DATE`; estado.
    - Sucursal de creación y autor.
- **`branch_employee`:** sedes laborales.
    - No modifica `branch_user` ni concede acceso al sistema.
    - No se puede retirar una sede activa si el profesional aún tiene horarios en ella. Las sedes inactivas se pueden retirar, conservando sus horarios históricos.
- **`professionals`:** una ficha por persona, con COP único que conserva los ceros iniciales.
- **`specialties` y `professional_specialty`:** catálogo único sin distinguir mayúsculas. Desactivar una especialidad no quita las asignaciones existentes; solo impide nuevas.
- **`professional_schedules`:**
    - Horas civiles semanales por sucursal, hasta cuatro tramos por día.
    - Deben caber en el horario efectivo de la sede y no cruzarse con otros tramos ni con horarios del mismo profesional en otras sucursales. Los tramos adyacentes son válidos.
- **`employee_absences`:** vacaciones, permisos u otras ausencias.
    - Se introducen en hora local de la clínica y se guardan como instantes UTC (`timestamptz`), con intervalos [inicio, fin) que no pueden solaparse.
    - Afectan a la persona en todas sus sedes; `branch_id` registra la sucursal responsable.
    - Cancelar conserva el periodo, el motivo y los autores.
- **`employee_documents`:**
    - Título, ruta interna aleatoria, MIME detectado, tamaño, autor, sucursal y estado de archivo.
    - PDF, JPEG o PNG de hasta 2 MB, en el disco privado `staff`, sin URL pública.
    - Las descargas son adjuntos autorizados en el backend, sin caché y con `nosniff`.
    - Archivar conserva el archivo. La ruta interna nunca se envía a Inertia.
- **`professional_commissions`:**
    - Porcentaje `NUMERIC(5,2)` entre 0 y 100, con fechas civiles de vigencia y sucursal.
    - No admite periodos cruzados en la misma sede. El alta empieza hoy o después (hora de Lima).
    - El cierre puede acortar un periodo, nunca ampliar uno cerrado ni cambiar el porcentaje.
    - No calcula producción, pagos, impuestos ni liquidaciones: eso corresponde a los módulos financieros.

Las escrituras que afectan a una persona se serializan con un bloqueo de su fila dentro de una transacción. Las Actions vuelven a comprobar la autorización y la asignación después del bloqueo. Los índices y restricciones de PostgreSQL refuerzan unicidad, rangos y claves foráneas.

## Autorización (módulo 04)

`EmployeePolicy` y `StaffAccess` deniegan por defecto. Todos los permisos de personal se pueden conceder por sucursal.

| Permiso                    | Acceso                                                                     |
| -------------------------- | -------------------------------------------------------------------------- |
| `staff.view`               | Directorio y ficha de las personas de sus sucursales.                      |
| `staff.manage`             | Incluye ver: altas, edición, estado, horarios, ausencias y especialidades. |
| `staff.documents_view`     | Consultar y descargar documentos privados. Requiere poder ver la ficha.    |
| `staff.documents_manage`   | Incluye ver documentos: cargarlos y archivarlos.                           |
| `staff.commissions_view`   | Consultar comisiones.                                                      |
| `staff.commissions_manage` | Incluye ver comisiones: registrarlas y cerrarlas.                          |

- **Ver** una ficha exige el permiso en al menos una sucursal de la persona. **Cambiarla** exige el permiso en **todas** sus sucursales.
- Documentos y comisiones tienen permisos propios: gestionar personal no los concede. Las colecciones no autorizadas no se envían a la vista.
- Las operaciones usan la sucursal activa (`BranchAccess::current()`), comprueban `canAccess()` y, cuando corresponde, que la persona esté asignada a esa sucursal.
- Vincular o desvincular una cuenta también exige el permiso de administración de usuarios. El vínculo no concede capacidades.

**Matriz inicial** (migración `2026_12_06_000007`; requiere la revisión del usuario):

| Rol                                                           | Permisos de personal                                                                            |
| ------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| Propietario y Administrador general                           | Los seis.                                                                                       |
| Administrador de sede                                         | `staff.view`, `staff.manage`, `staff.documents_view` y `staff.documents_manage` (por sucursal). |
| Director clínico                                              | `staff.view`.                                                                                   |
| Contador y Auditor                                            | `staff.view` y `staff.commissions_view`.                                                        |
| Superadministrador técnico, Odontólogo, Recepcionista y demás | Ninguno.                                                                                        |

## Auditoría

Cada cambio queda en `audit_logs` (`AuditEvent::Staff*`), con la persona o la especialidad como sujeto y la sucursal responsable:

- Fichas creadas, editadas o con cambio de estado.
- Especialidades, horarios, ausencias registradas o canceladas.
- Documentos cargados, descargados o archivados.
- Comisiones registradas o cerradas.

Solo se guardan identificadores, fechas y nombres de campos cambiados, nunca documentos de identidad, contacto, motivos, títulos de documentos ni porcentajes.

## Integración con la futura agenda

`ProfessionalAvailability::isAvailable()` verifica:

- El estado de la persona y de la sede, y la asignación.
- Las fechas laborales y el horario profesional.
- La apertura efectiva de la sede y la ausencia de bloqueos.

Los futuros endpoints de citas y atenciones deben autorizar primero con permisos del catálogo y usar después esta regla.

## Uso local

```powershell
php artisan migrate
php artisan db:seed   # sobre una base vacía: incluye el personal ficticio
```

`DemoSeeder` crea dos especialidades y tres fichas:

- Odontología, vinculada a `odontologia@demo.test`, profesional en Central y Miraflores.
- Recepción, vinculada a `recepcion@demo.test`.
- Un profesional inactivo.

`admin@demo.test` (Propietario) ve y gestiona todo el personal.

## Archivos principales

- **Migraciones:**
    - `2026_12_06_000006_create_staff_module_tables.php`: tablas del personal.
    - `2026_12_06_000007_grant_staff_permissions_to_roles.php`: matriz de permisos.
- **Modelos:** `Employee`, `Professional`, `Specialty`, `ProfessionalSchedule`, `EmployeeAbsence`, `EmployeeDocument` y `ProfessionalCommission`.
- **Backend:**
    - Form Requests en `app/Http/Requests/Staff/`, controladores en `app/Http/Controllers/Staff/` y Actions en `app/Actions/Staff/`.
    - `EmployeePolicy`, `StaffAccess` (alcance por sucursal) y `ProfessionalAvailability`.
    - Rutas en `routes/staff.php`, incluidas desde `web.php`.
- **Frontend:** páginas `resources/js/pages/staff/{index,form,specialties}.tsx`, componentes en `resources/js/components/staff/` y contrato en `resources/js/types/staff.ts`.
- **Compartidos:** `auth.can.viewStaff`, entradas de Personal y Profesionales en `navigation.ts`, disco `staff` en `filesystems.php` y los permisos y eventos en los enums del 04.

## Pruebas

`tests/Feature/Staff/StaffModuleTest.php`, el conjunto de Codex adaptado a roles y permisos, cubre:

- Denegación sin permisos (también para el superadministrador técnico).
- Normalización, duplicados, estado independiente de la cuenta y acceso de solo lectura.
- Alcance por sucursal, incluida una ficha compartida con sucursales sin acceso.
- Filtros, especialidades, horarios y cruces entre sedes.
- Ausencias en UTC, identificadores subordinados y disponibilidad.
- Documentos privados y su auditoría; subidas inválidas.
- Comisiones `NUMERIC` sin reescritura histórica y permisos independientes.
- La matriz de roles predeterminados y el Administrador de sede limitado a su sucursal.

`DemoSeederTest` cubre el personal ficticio.

## Verificación

Ver el informe del commit del módulo. La revisión visual de Codex se hizo en su rama, antes de la adaptación. Las vistas no cambiaron, salvo la integración con el menú.
