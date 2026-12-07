# Módulo 05 — notas de las vistas

Las vistas del personal las diseñó Codex en la rama `codex/vistas-modulo-05`. Claude Code las integró sin cambios funcionales en `feature/modulo-05-personal`, junto con el backend adaptado al módulo 04 ([05-staff.md](../modules/05-staff.md), [ADR 0011](../decisions/0011-staff-module.md)). El contrato de datos está en [README.md](README.md) ("Personal (módulo 05)") y en `resources/js/types/staff.ts`.

## Interfaz

- **Directorio:** búsqueda y filtros en el servidor (tipo, estado y sucursal), paginación y estado vacío. En móvil, el estado y las sedes se muestran dentro de la fila.
- **Ficha laboral:** datos normalizados, identificación, contacto, fechas civiles, sedes y cuenta vinculada opcional.
- **Perfil odontológico:** COP conservado como texto y especialidades del catálogo.
- **Secciones:** horario, ausencias y vacaciones, documentos y comisiones. Siempre se muestra la sucursal responsable.
- **Permisos:** lo que se puede leer o gestionar lo deciden las capacidades del backend. Documentos y comisiones se ocultan sin sus permisos propios.
- **Confirmaciones** para desactivar, cancelar una ausencia, archivar un documento, cerrar una comisión y cambiar el estado de una especialidad.
- **Accesibilidad y diseño:**
    - `FormField` asocia etiquetas, ayudas y errores.
    - Se respetan el tema claro y oscuro, el teclado y el diseño adaptable.
    - Los selectores nativos de fecha y hora heredan `color-scheme` del tema.

## Datos de revisión

`php artisan db:seed` (con `DemoSeeder`) carga tres fichas ficticias sobre una base vacía. Para revisar permisos, asigna roles desde Usuarios o con `php artisan app:assign-role`.
