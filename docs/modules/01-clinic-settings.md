# Módulo 01 — Configuración general de la clínica

## Objetivo

Registrar los datos generales que identifican a **la** clínica (única) en todo el sistema: identificación legal, ubicación, contacto e identidad visual.

## Alcance

**Incluido**

- Registro único de la clínica: razón social, nombre comercial, RUC (con dígito verificador), dirección fiscal, ubigeo, teléfono, correo, sitio web y logotipo.
- El nombre comercial y el logotipo reemplazan al nombre e icono provisionales en el sidebar, la autenticación, el sitio público y la página de error.
- Pantalla **Clínica** (sidebar → Administración), en modo de solo lectura para quien no es administrador.
- Autorización: hasta el módulo 04, regla transitoria `SYSTEM_ADMIN_EMAILS` (ADR 0007). Desde el módulo 04, permiso `clinic.update` ([ADR 0009](../decisions/0009-roles-and-permissions.md)).
- Estado de la configuración en el dashboard.

**Excluido**

- Sucursales y la herencia de configuraciones por sucursal (módulo de sucursales).
- Usuarios, roles y permisos.
- Catálogo de ubigeos INEI (departamento, provincia y distrito).
- Consulta del RUC en SUNAT.
- Auditoría de cambios con historial de valores.

### Decisión de alcance: configuración regional

La propuesta inicial incluía valores regionales editables a nivel de clínica. Se decidió **no** hacerlos editables:

- La única zona horaria de Perú es `America/Lima`.
- El sol (PEN) es la moneda de curso legal.
- Los formatos están fijados por la especificación.

Por eso son **restricciones del sistema** (nivel 1 de la precedencia) y la pantalla los muestra en solo lectura. Los valores corporativos editables se añadirán cuando un módulo los necesite (por ejemplo, la duración por defecto de las citas en Agenda), con la precedencia sistema → clínica → sucursal → usuario.

La página recibe esos valores en la prop `regionalSettings`. Hasta el 06/12/2026 se llamaba `regional` y reemplazaba la prop compartida del mismo nombre: la fecha de "Última actualización" se formateaba con el idioma del navegador ([solicitud 001](../frontend/backend-requests.md)).

## Implementación

| Pieza                                                                 | Archivo                                                                                                        |
| --------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| Migración (tabla `clinics`, registro único y `CHECK` de RUC y ubigeo) | `database/migrations/2026_12_05_000001_create_clinics_table.php`                                               |
| Modelo                                                                | `app/Models/Clinic.php` (`Clinic::current()`)                                                                  |
| Validación                                                            | `app/Http/Requests/Clinic/UpdateClinicRequest.php`, `app/Rules/Ruc.php`, `app/Rules/Ubigeo.php`                |
| Autorización                                                          | `app/Policies/ClinicPolicy.php`, `config/system.php`                                                           |
| Operación de negocio                                                  | `app/Actions/Clinic/UpdateClinicProfile.php` (transacción y manejo del logotipo)                               |
| Controladores                                                         | `app/Http/Controllers/Clinic/ClinicController.php`, `ClinicLogoController.php`                                 |
| Rutas                                                                 | `GET/PUT /clinica` (`auth` + `verified`), `GET /clinica/logo` (pública)                                        |
| Props compartidas                                                     | `name`, `clinic.configured`, `clinic.logoUrl`, `auth.can.manageClinic` (`HandleInertiaRequests`)               |
| Frontend                                                              | `pages/clinic/edit.tsx`, `components/shared/clinic-logo.tsx`, `lib/navigation.ts`, `pages/dashboard/index.tsx` |
| Fábrica de pruebas                                                    | `database/factories/ClinicFactory.php` (datos ficticios)                                                       |

### Reglas de negocio y seguridad

- **Una sola clínica:** columna `singleton` siempre `true` y única. La base rechaza un segundo registro.
- **RUC:** 11 dígitos, prefijo 10/15/16/17/20 y dígito verificador (módulo 11). Se valida en PHP y el formato también con un `CHECK` en PostgreSQL. No consulta SUNAT.
- **Ubigeo:** 6 dígitos con departamento entre 01 y 25 (validado en PHP y con `CHECK`).
- **Normalización:** se quitan los espacios sobrantes, el RUC queda solo con dígitos y el correo en minúsculas.
- **Sitio web:** solo `http` o `https` (se rechazan esquemas como `javascript:`).
- **Logotipo:** PNG, JPG o WEBP, máximo 1 MB y 2048 × 2048 px. **No se aceptan SVG**, porque pueden contener scripts. Se guarda en el disco privado `local`, en `storage/app/private/clinic/`, y se sirve con `/clinica/logo` (`Cache-Control` público, `Content-Security-Policy: default-src 'none'` y `nosniff`). El logo anterior se elimina después de confirmar la transacción. No requiere `storage:link`.
- **Trazabilidad:** `updated_by` y `updated_at`. Desde el módulo 04, cada cambio queda en `audit_logs` con los valores anteriores y nuevos de los campos modificados (del logo, solo que cambió). Antes, un log técnico registraba solo los nombres de los campos.

### Configuración

Después de crear el usuario con `php artisan app:create-user`, nómbralo propietario con `php artisan app:assign-role <correo> owner` (módulo 04). La regla anterior, `SYSTEM_ADMIN_EMAILS`, ya no existe.

El **título de la pestaña del navegador** y el **remitente de los correos** siguen usando `APP_NAME`: conviene darle el mismo valor que el nombre comercial.

## Pruebas

- `tests/Feature/Clinic/ClinicSettingsTest.php` (feature, PostgreSQL): acceso y middleware, solo lectura para el personal, 403 para quien no es administrador, creación y actualización por un administrador, unicidad en la base, `CHECK` de RUC y ubigeo, mensajes de validación en español, normalización, ciclo de vida del logotipo (guardar, servir, reemplazar, quitar) y rechazo de SVG, archivos grandes y dimensiones excesivas.
- `tests/Unit/RucTest.php`: RUC válidos e inválidos y algoritmo del dígito verificador.
- **Verificación en el navegador** (con DOM y consola; panel oculto, sin capturas): validación del RUC en la interfaz, guardado con logotipo, propagación del nombre y el logo al sidebar, la página pública y el dashboard, y modo de solo lectura.

## Criterios de aceptación

| Criterio                                                              | Estado                                      |
| --------------------------------------------------------------------- | ------------------------------------------- |
| Un administrador puede registrar y actualizar los datos de la clínica | ✅                                          |
| Solo existe un registro de clínica (garantizado por la base de datos) | ✅                                          |
| RUC y ubigeo validados (aplicación y base de datos)                   | ✅                                          |
| Quien no es administrador solo puede ver; el backend lo bloquea (403) | ✅                                          |
| El nombre comercial y el logo se muestran en todo el sistema          | ✅                                          |
| Logotipo seguro (sin SVG, almacenamiento privado)                     | ✅                                          |
| Interfaz en español, accesible y responsive                           | ✅ (revisión visual con capturas pendiente) |
| Pruebas, Pint, Larastan, TypeScript, lint y build                     | ✅ (ver el informe)                         |

## Riesgos y trabajo pendiente

- ~~Autorización transitoria con `SYSTEM_ADMIN_EMAILS`~~: reemplazada por roles y permisos en el módulo 04.
- Catálogo de ubigeos INEI pendiente (hoy solo se valida el formato).
- El título de las pestañas usa `APP_NAME`.
- Auditoría con historial de cambios pendiente (módulo de auditoría).
- Revisión visual con capturas pendiente.
