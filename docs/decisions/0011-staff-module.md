# 0011. Personal: permisos del módulo 04, disponibilidad e historial

- **Estado:** Aceptada (06/12/2026). Reemplaza la propuesta de Codex de la rama `codex/vistas-modulo-05` (su "ADR 0009, permisos explícitos del personal"), que usaba concesiones propias.

## Contexto

Codex implementó el módulo 05 completo (backend y vistas) antes de que existiera el módulo 04. Para no depender de `SYSTEM_ADMIN_EMAILS`, creó su propia autorización: la tabla `staff_access_grants`, el servicio `StaffAccess` y el comando `app:staff-access`. También creó una auditoría propia, `staff_audit_events`. El usuario pidió terminar el 05 adaptando ese trabajo al 04, para no tener dos sistemas de permisos ni dos auditorías.

## Decisión

1. **Permisos del catálogo del 04.**
    - Se añaden a `App\Enums\Permission` seis permisos: `staff.view`, `staff.manage`, `staff.documents_view`, `staff.documents_manage`, `staff.commissions_view` y `staff.commissions_manage`.
    - Todos se pueden conceder por sucursal: un Administrador de sede gestiona solo el personal de su sucursal.
    - Una migración de datos los concede a los roles predeterminados. La remuneración (comisiones) va solo a quien la necesita.
2. **`StaffAccess` se conserva, pero solo como regla de alcance.**
    - Traduce una capacidad ("view", "manage"…) a permisos del catálogo; "manage" incluye "view".
    - Calcula en qué sucursales la tiene el usuario:
        - Con una asignación global, en todas sus sucursales accesibles, o en todas si tiene acceso a todas las sucursales.
        - Con asignaciones por sucursal, en las sucursales accesibles que estas cubren.
    - Ver una ficha exige la capacidad en al menos una sucursal de la persona. Cambiarla exige la capacidad en **todas** sus sucursales.
    - Desaparecen `staff_access_grants`, `StaffAccessGrant` y `app:staff-access`. Los roles se asignan desde Usuarios o con `app:assign-role`.
3. **Auditoría común.**
    - Las Actions del personal escriben en `audit_logs` mediante `RecordAuditEvent`, con nuevos casos de `AuditEvent` (`staff.*`).
    - El sujeto es la persona (`employee`) o la especialidad, y la sucursal es la responsable de la operación.
    - Solo se guardan identificadores, fechas y nombres de campos cambiados. Nunca números de documento, contacto, motivos de ausencia, títulos de documentos ni porcentajes: el visor de auditoría lo pueden abrir roles sin permisos de personal.
    - Desaparece `staff_audit_events`.
4. **Se mantienen las decisiones de Codex sobre el dominio:**
    - La ficha laboral, la cuenta de acceso y el perfil odontológico son independientes; vincular una cuenta no concede nada.
    - El historial se conserva: nada se borra, las ausencias se cancelan y los documentos se archivan.
    - Las ausencias bloquean a la persona en todas sus sedes. Los horarios y las comisiones son por sede.
    - Las comisiones son `NUMERIC` con vigencia y no se reescribe un porcentaje histórico.
    - `ProfessionalAvailability` será la regla de disponibilidad que usará la agenda.
5. **Datos de demostración en un solo seeder.** El personal ficticio se incorpora a `DemoSeeder`, que también ejecuta `php artisan db:seed`. Se elimina `StaffDemoSeeder`.

## Alternativas consideradas

- **Conservar las concesiones de Codex junto a los roles:** dos fuentes de verdad para la autorización. Se descartó.
- **Permisos de personal solo globales:** más simple, pero un Administrador de sede no podría gestionar a su equipo. Se descartó, porque el 04 ya resuelve el alcance por sucursal.
- **Mantener una auditoría propia del personal:** duplica el visor y las reglas de solo inserción. Se descartó.

## Consecuencias

- La matriz de permisos del personal requiere la revisión del usuario (ver `docs/modules/05-staff.md`).
- Los futuros módulos de agenda y atenciones deben autorizar primero con permisos del catálogo y luego llamar a `ProfessionalAvailability`.
