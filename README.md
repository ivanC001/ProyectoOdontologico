# Sistema de gestión odontológica

Aplicación web para una clínica odontológica privada en Perú, con sede principal y sucursales. Este repositorio contiene el **Módulo 00 (inicialización)**: infraestructura, autenticación, diseño base y dashboard inicial. Los módulos clínicos, financieros y operativos se implementarán después. Las reglas de desarrollo están en [AGENTS.md](AGENTS.md).

## Stack y versiones verificadas

| Componente         | Versión           |
| ------------------ | ----------------- |
| PHP                | 8.5.13            |
| Laravel            | 13.45.0           |
| Composer           | 2.11.2            |
| PostgreSQL         | 17.11             |
| Node.js / npm      | 26.13.0 / 11.20.0 |
| React / TypeScript | 19.3.1 / 5.9.3    |
| Inertia (React)    | 3.11.0            |
| Tailwind CSS       | 4.3.5             |
| Vite+              | 1.8.0             |
| Pest               | 5.3.7             |

Autenticación: Laravel Fortify (starter kit oficial), con doble factor y llaves de acceso (passkeys). **El registro público está desactivado.**

## Requisitos

- PHP 8.3+ con `pdo_pgsql`, `pgsql`, `intl`, `bcmath`, `mbstring`, `openssl`.
- Composer 2, Node.js 22.18+ y binarios de PostgreSQL 17 (en Windows: `C:\Program Files\PostgreSQL\17\bin`).

## Instalación (desarrollo)

```bash
composer install
npm install
```

1. Copia `.env.example` a `.env` y `.env.testing.example` a `.env.testing`, completa `DB_USERNAME` (`odontologia_dev` / `odontologia_test`) y una contraseña larga y aleatoria en cada archivo, y genera las claves:
    ```bash
    php artisan key:generate
    php artisan key:generate --env=testing
    ```
2. PostgreSQL del proyecto: un clúster propio en `.postgres/` (no versionado), que escucha solo en `127.0.0.1:5433`, no es un servicio de Windows y no necesita permisos de administrador:
    ```bash
    .\database\postgres\local-server.ps1 init
    ```
    Este comando crea los usuarios sin privilegios de superusuario y las bases `odontologia` y `odontologia_testing`. **Después de reiniciar el equipo** hay que volver a iniciarlo:
    ```bash
    .\database\postgres\local-server.ps1 start
    ```
    Si prefieres usar otra instalación de PostgreSQL, ejecuta `.\database\postgres\setup-local.ps1 -Port 5432`, que pedirá la contraseña de su superusuario.
3. Ejecuta las migraciones y crea el primer usuario (es interactivo y no hay cuentas ni contraseñas predeterminadas):
    ```bash
    php artisan migrate
    php artisan app:create-user
    ```
4. Nombra propietario a ese usuario (todos los permisos administrativos):
    ```bash
    php artisan app:assign-role <correo> owner
    ```
    El mismo comando sirve para recuperarse si no queda ningún propietario activo ([ADR 0009](docs/decisions/0009-roles-and-permissions.md)).
5. Invita al resto del personal desde **Usuarios** y asígnale roles desde su ficha. En desarrollo (`MAIL_MAILER=log`), el correo con el enlace de invitación se escribe en `storage/logs/laravel-AAAA-MM-DD.log`.

**Para desarrollar o revisar la interfaz,** en lugar de los pasos 3 a 5 puedes cargar datos ficticios sobre una base vacía con `php artisan migrate` y `php artisan db:seed`:

- Se crean la clínica, tres sucursales, los horarios y cinco cuentas `@demo.test`.
- El comando imprime una vez la contraseña aleatoria de las cuentas activas.
- `admin@demo.test` es propietario; las demás cuentas tienen roles por sucursal.
- Solo funciona en los entornos `local` y `testing`. Detalles en [docs/frontend/README.md](docs/frontend/README.md).

## Ejecución local

```bash
$env:SERVER_PORT='8010'; composer run dev
```

Abre http://localhost:8010. Uso el 8010 porque en este equipo el 8000 y el 8001 suelen estar ocupados por otros proyectos.

## Calidad y pruebas

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run types:check
npm run check
npm run build
```

Las pruebas corren sobre PostgreSQL (`odontologia_testing`), nunca sobre la base de desarrollo.

## Trabajo con agentes

Las reglas permanentes están en [AGENTS.md](AGENTS.md); Claude Code las carga a través de `CLAUDE.md`. El backend lo programa Claude Code y las vistas, Codex:

- Guía de vistas: [resources/js/AGENTS.md](resources/js/AGENTS.md).
- Flujo de trabajo y contrato de cada página: [docs/frontend/README.md](docs/frontend/README.md).
- Solicitudes de las vistas al backend: [docs/frontend/backend-requests.md](docs/frontend/backend-requests.md).

Codex debe iniciarse en la raíz del repositorio, para que los comandos (`npm`, `php artisan`) funcionen.

## Problemas frecuentes

- **Composer falla en Windows con "Permission denied" en `vendor/composer/tmp-*.zip`**: ejecuta `$env:COMPOSER_MAX_PARALLEL_HTTP='1'` antes de `composer install`.
- **No conecta a la base de datos**: el servidor del proyecto no está iniciado. Ejecuta `local-server.ps1 start`.
- **Los cambios del frontend no se ven**: comprueba que `composer run dev` esté corriendo (crea `public/hot`).
