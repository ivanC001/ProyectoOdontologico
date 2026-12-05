# Seguridad

> Los controles técnicos de este documento **no garantizan por sí solos** el cumplimiento legal. Ver "Normativa".

## Controles implementados y verificados (módulo 00)

| Control                      | Implementación                                                                                                                                                                                                | Verificación                                              |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------- |
| Autenticación oficial        | Laravel Fortify (starter kit): login, 2FA TOTP, passkeys, verificación de correo, recuperación de contraseña.                                                                                                 | Pruebas `tests/Feature/Auth/*`.                           |
| Registro público desactivado | `Features::registration()` retirado; sin rutas `/register`.                                                                                                                                                   | `RegistrationTest`.                                       |
| Primer usuario               | `php artisan app:create-user` interactivo; sin cuentas ni contraseñas predeterminadas; confirmación extra en producción.                                                                                      | `CreateUserCommandTest`.                                  |
| Contraseñas                  | Hash bcrypt (cast `hashed`). En producción: mínimo 12, mayúsculas/minúsculas, números, símbolos y comprobación de filtraciones (`uncompromised`).                                                             | Kit + configuración.                                      |
| Rate limiting                | Login 5/min (correo + IP), 2FA 5/min, passkeys 10/min, verificación 6/min y **recuperación/restablecimiento de contraseña 5/min por IP** (añadido; Fortify no lo trae).                                       | `AuthenticationTest`, `PasswordResetSecurityTest`.        |
| Anti-enumeración             | Mismo mensaje y misma respuesta HTTP para correos registrados y no registrados (`PasswordResetLinkResponse`); mensaje de login genérico.                                                                      | `PasswordResetSecurityTest`, `RegionalConfigurationTest`. |
| CSRF y sesiones              | Middleware web de Laravel; sesión en base de datos **cifrada** (`SESSION_ENCRYPT=true`), `HttpOnly`, `SameSite=lax`, regeneración en login/logout (Fortify).                                                  | Configuración.                                            |
| Cookies Secure               | `SESSION_SECURE_COOKIE=true` obligatorio en producción (HTTPS).                                                                                                                                               | Pendiente de despliegue.                                  |
| Autorización de la clínica   | `ClinicPolicy`: ver, cualquier usuario verificado; editar, solo `SYSTEM_ADMIN_EMAILS` (transitorio, ADR 0007). El logotipo no admite SVG y se sirve desde el almacenamiento privado con `default-src 'none'`. | `ClinicSettingsTest`.                                     |
| Autoeliminación de cuentas   | Retirada: las cuentas del personal se gestionan por administración y deben conservar trazabilidad.                                                                                                            | `ProfileUpdateTest`.                                      |
| Minimización de datos        | Al navegador solo se envían `id, name, email, email_verified_at` del usuario.                                                                                                                                 | `DashboardTest`.                                          |
| Cabeceras HTTP               | `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Cross-Origin-Opener-Policy`, `Permissions-Policy` y HSTS en producción con HTTPS.                                                      | `ApplicationTest`.                                        |
| Errores                      | Páginas en español para 403, 404, 429, 500 y 503; 419 devuelve a la página anterior con un aviso. Sin trazas mientras `APP_DEBUG=false`.                                                                      | `ApplicationTest` (404).                                  |
| Logs                         | Canal diario con retención de 14 días (`LOG_DAILY_DAYS`); `request_id` en el contexto de cada entrada y en la cabecera `X-Request-Id`; campos de contraseña, código y token excluidos del flash de errores.   | `ApplicationTest`.                                        |
| Base de datos                | Usuarios sin superusuario, conexión solo local, aislamiento entre entornos.                                                                                                                                   | `DatabaseTest`.                                           |
| Secretos                     | `.env`, `.env.testing` y `.postgres/` excluidos de Git; plantillas `.example` sin valores.                                                                                                                    | Revisión de `.gitignore`.                                 |

## Clasificación de datos

| Nivel                      | Ejemplos                                                           | Tratamiento                                                                                 |
| -------------------------- | ------------------------------------------------------------------ | ------------------------------------------------------------------------------------------- |
| 1. Pública                 | Nombre comercial, sedes, horarios publicados.                      | Sin restricciones.                                                                          |
| 2. Interna                 | Configuración operativa, tarifarios internos, reportes agregados.  | Solo usuarios autenticados y autorizados.                                                   |
| 3. Personal                | Nombre, DNI, teléfono y correo de pacientes y personal.            | Autorización por rol y sucursal, minimización, sin logs.                                    |
| 4. Clínica sensible        | Historias clínicas, odontogramas, diagnósticos, recetas, imágenes. | Acceso estrictamente autorizado y auditado, almacenamiento privado, nunca en logs técnicos. |
| 5. Credenciales y secretos | Contraseñas, tokens, claves API, certificados.                     | Nunca en Git ni en logs; rotación; gestor de secretos en producción.                        |

Los **logs técnicos** sirven para diagnóstico y no deben convertirse en un almacén secundario de información personal o clínica. La **auditoría de negocio** (quién vio o cambió qué) será un módulo propio con su propio almacenamiento.

## Pendiente (riesgos conocidos)

- **Content-Security-Policy:** no se configuró. Debe diseñarse junto con Vite (desarrollo), Inertia SSR y el script de tema en línea.
- **Roles y permisos:** módulo posterior; hoy todo usuario autenticado y verificado accede al dashboard y a sus preferencias. No usar `is_admin` ni condiciones dispersas.
- **Auditoría, backups, monitoreo, HTTPS y despliegue:** fuera del alcance del módulo 00.
- **Paquetes oficiales en versión 0.x** (Wayfinder, Passkeys): autorizados; revisar sus cambios en cada actualización.

## Normativa (revisión legal pendiente)

Antes de operar con datos reales, un especialista debe revisar el cumplimiento de, al menos:

- Ley N.º 29733, Ley de Protección de Datos Personales, y su **reglamento vigente** (verificar la versión actual; el reglamento fue actualizado mediante el D.S. N.º 016-2024-JUS).
- Las disposiciones sobre historias clínicas: por ejemplo, la Ley N.º 30024 (Registro Nacional de Historias Clínicas Electrónicas) y la norma técnica de salud del MINSA para la gestión de la historia clínica. Hay que verificar cuál es la versión vigente.
- Las obligaciones de inscripción de bancos de datos personales ante la autoridad competente.

Este sistema **no afirma cumplir** estas normas solo por implementar controles técnicos.

## Lista de verificación para producción

`APP_ENV=production`, `APP_DEBUG=false`, HTTPS obligatorio, `SESSION_SECURE_COOKIE=true`, `APP_KEY` único, usuarios de base de datos separados (ver `database.md`), PostgreSQL no expuesto, backups cifrados y probados, logs con retención definida, correo transaccional real y `php artisan config:cache`.
