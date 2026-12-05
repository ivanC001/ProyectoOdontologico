# Módulo 00 — Inicialización del sistema

## Objetivo

Establecer la infraestructura base: Laravel con PostgreSQL, React/TypeScript/Inertia/Tailwind, sistema de diseño, layouts, autenticación oficial, configuración regional de Perú, seguridad inicial, pruebas, control de versiones y documentación. **No incluye funcionalidades clínicas.**

## Alcance

**Incluido:** instalación y adaptación del starter kit, PostgreSQL (desarrollo y pruebas), español y configuración regional, tokens visuales y temas, layouts administrativo, público y de autenticación, dashboard inicial, seguridad base, pruebas, CI opcional y documentación.

**Excluido (módulos posteriores):** clínica, sucursales, usuarios y roles, personal, pacientes, agenda, historia clínica, odontograma, finanzas, inventario, facturación, comunicaciones, reportes y auditoría.

## Implementación (resumen)

| Área       | Detalle                                                                                                                                                                                                         |
| ---------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Proyecto   | Laravel 13.45 creado con el instalador oficial (`laravel new --php --react --database sqlite --pest --npm --no-boost`) y migrado después a PostgreSQL. Se retiró `laravel/chisel` (no se usaba).                |
| PostgreSQL | Clúster del proyecto en 127.0.0.1:5433 (`database/postgres/local-server.ps1`), usuarios `odontologia_dev` y `odontologia_test` sin superusuario, ICU `es-PE`, `timestamptz` en las migraciones base.            |
| Regional   | `config/regional.php`, `APP_LOCALE=es`, `lang/es/*`, `lang/es.json`, Carbon en español, prop compartida `regional` y `lib/format.ts`.                                                                           |
| Diseño     | Tokens en `resources/css/app.css` (contraste verificado), Inter y Manrope autoalojadas, logotipo provisional y tema claro, oscuro o del sistema.                                                                |
| Interfaces | Sidebar por grupos (módulos futuros deshabilitados), header, dashboard, página pública, autenticación rediseñada, preferencias personales y página de error.                                                    |
| Seguridad  | Registro desactivado, `app:create-user`, sin autoeliminación de cuentas, anti-enumeración, rate limit en recuperación de contraseña, cabeceras de seguridad, `request_id`, sesión cifrada y errores en español. |
| Calidad    | Pest (PostgreSQL), Pint, Larastan nivel 7, `tsc`, Vite+ (`vp check`) y build.                                                                                                                                   |
| Git / CI   | `git init` (sin commits); `.gitignore` corregido (versiona `AGENTS.md` y `CLAUDE.md`; excluye `.env.testing`, `.postgres`, respaldos); workflow de GitHub Actions opcional con PostgreSQL 17.                   |

## Archivos relevantes

- **Backend:** `app/Console/Commands/CreateUser.php`, `app/Http/Controllers/DashboardController.php`, `app/Http/Middleware/{AssignRequestId,SecurityHeaders,ThrottlePasswordResets}.php`, `app/Http/Responses/PasswordResetLinkResponse.php`, `app/Providers/{AppServiceProvider,FortifyServiceProvider}.php`, `app/Actions/Fortify/CreateNewUser.php`, `bootstrap/app.php`, `config/{regional,database,fortify}.php`, `routes/{web,settings}.php`, `database/migrations/*`, `database/postgres/*`.
- **Frontend:** `resources/css/app.css`, `resources/js/app.tsx`, `resources/js/layouts/*`, `resources/js/components/{app-sidebar,app-sidebar-header,nav-main,app-logo,app-logo-icon,user-menu-content,user-info,input-error,text-link,appearance-tabs}.tsx`, `resources/js/components/shared/*`, `resources/js/lib/{navigation,format}.ts`, `resources/js/hooks/use-regional-format.ts`, `resources/js/pages/**`, `resources/views/app.blade.php`, `vite.config.ts`.
- **Pruebas:** `tests/TestCase.php`, `tests/Feature/{ApplicationTest,DatabaseTest,RegionalConfigurationTest,DashboardTest,ExampleTest}.php`, `tests/Feature/Auth/{RegistrationTest,PasswordResetSecurityTest}.php`, `tests/Feature/Console/CreateUserCommandTest.php`, `tests/Feature/Settings/ProfileUpdateTest.php`.
- **Configuración:** `.env.example`, `.env.testing.example`, `phpunit.xml`, `.gitignore`, `composer.json`, `.github/workflows/tests.yml`.

## Dependencias añadidas

| Paquete                                    | Motivo                                        |
| ------------------------------------------ | --------------------------------------------- |
| `@fontsource/inter`, `@fontsource/manrope` | Fuentes autoalojadas sin peticiones externas. |

Retirado: `laravel/chisel`. No se instalaron Redis, Horizon, Reverb, Octane, Sanctum, Spatie Permission, librerías de gráficos ni de calendario, ni SDKs externos.

## Comandos utilizados (reales)

```bash
laravel new odontologico --php --react --database sqlite --pest --npm --no-boost
composer remove laravel/chisel
npm install @fontsource/inter@^5 @fontsource/manrope@^5
.\database\postgres\local-server.ps1 init
php artisan migrate
php artisan wayfinder:generate --with-form
```

## Pruebas

Ver el informe final. Comandos: `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `npm run types:check`, `npm run check`, `npm run build`.

## Criterios de aceptación

| Criterio                                                         | Estado                                                                                     |
| ---------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| Laravel instalado; versiones estables y compatibles              | ✅ Laravel 13.45.0, PHP 8.5.13 (≥ 8.3). Wayfinder y Passkeys 0.x, autorizados.             |
| PHP cumple los requisitos                                        | ✅ Extensiones verificadas.                                                                |
| PostgreSQL configurado                                           | ✅ 17.11 (la 19.0 queda diferida por decisión).                                            |
| Base de datos de pruebas independiente                           | ✅ `odontologia_testing`, con protección en `TestCase`.                                    |
| Migraciones iniciales                                            | ✅                                                                                         |
| React, TypeScript, Inertia y Tailwind funcionan                  | ✅ `tsc`, build y navegador.                                                               |
| Componentes visuales necesarios                                  | ✅                                                                                         |
| Layouts administrativo, público y de autenticación               | ✅                                                                                         |
| Sidebar responsive y header                                      | ✅ Verificado en escritorio y móvil (375 px, sin desbordamiento).                          |
| Dashboard inicial                                                | ✅ Sin datos inventados.                                                                   |
| Tema claro y tema oscuro                                         | ✅ Funcional (tokens aplicados y persistencia). ⚠️ Revisión visual con capturas pendiente. |
| Interfaz en español; configuración regional de Perú              | ✅                                                                                         |
| Autenticación; rutas privadas protegidas                         | ✅                                                                                         |
| Registro público desactivado                                     | ✅                                                                                         |
| Mecanismo seguro para el usuario inicial                         | ✅ `php artisan app:create-user`                                                           |
| Pruebas automatizadas                                            | ✅ Ver el informe final.                                                                   |
| Frontend compila; TypeScript sin errores; formato                | ✅                                                                                         |
| Sin secretos versionados                                         | ✅ Revisado `.gitignore`; aún no hay commits.                                              |
| Sin infraestructura multiempresa ni módulos clínicos anticipados | ✅ Verificado por prueba (`DatabaseTest`).                                                 |
| README, AGENTS.md, ADR y documentación                           | ✅                                                                                         |
| Bloqueos y limitaciones documentados                             | ✅                                                                                         |

## Riesgos y limitaciones

- **Revisión visual con capturas pendiente:** el panel del navegador estuvo oculto. La verificación se hizo con el DOM, los estilos computados y la consola.
- **Content-Security-Policy no configurada** (ver `security.md`).
- **PostgreSQL del proyecto no es un servicio:** hay que iniciarlo después de reiniciar el equipo.
- **Inertia SSR** está habilitado en la configuración del kit, pero no hay proceso SSR para producción: definirlo al desplegar.
- **El chunk `wayfinder` pesa unos 390 kB** (unos 122 kB en gzip) en la compilación: revisar antes de producción.
- **PHP 8.6 y PostgreSQL 19 disponibles:** se usan 8.5 y 17 por decisión del usuario.
- **El workflow de CI no se ha ejecutado** (no hay repositorio remoto).
- **Revisión legal pendiente** (Ley 29733 y normativa de historias clínicas).

## Trabajo pendiente

1. Revisión visual (claro, oscuro y móvil) con el panel del navegador visible.
2. Primer commit (requiere autorización).
3. Módulo 01: configuración general de la clínica, tras la aprobación de este módulo.
