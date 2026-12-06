# 0008. División del trabajo entre backend (Claude Code) y vistas (Codex)

- **Estado:** Aceptada (06/12/2026).

## Contexto

El usuario decidió que Codex programe las vistas y que Claude Code siga con el backend. Para que dos agentes trabajen en el mismo repositorio sin pisarse, hace falta:

- Que cada uno conozca sus límites.
- Que exista un contrato explícito entre el backend y las vistas.
- Que haya datos para ver las pantallas sin usar datos reales.

Codex construye sus instrucciones con los `AGENTS.md` que encuentra **desde la raíz del proyecto hasta el directorio en que se inicia**, como máximo uno por directorio, y los más cercanos prevalecen. Por defecto, deja de añadir archivos al llegar a 32 KiB (`project_doc_max_bytes`). La documentación no aclara si carga el `AGENTS.md` de un subdirectorio cuando se inicia en la raíz y edita archivos de ese subdirectorio. Fuentes: [AGENTS.md en Codex](https://developers.openai.com/codex/guides/agents-md) y [configuración avanzada](https://developers.openai.com/codex/config-advanced).

## Decisión

- **Reglas comunes:** `AGENTS.md` en la raíz, que Claude Code importa desde `CLAUDE.md`. Una sección indica la división del trabajo y obliga a leer la guía de vistas antes de tocar `resources/js` o `resources/css`, por si Codex no la carga solo.
- **Guía de vistas:** `resources/js/AGENTS.md`. Define:
    - El alcance: qué puede y qué no puede modificar.
    - Las convenciones de Inertia y Wayfinder, y el sistema de diseño y la accesibilidad.
    - Los comandos de verificación y la definición de terminado.
- **Contrato:**
    - Tipos en `resources/js/types/`, y en `docs/frontend/README.md` las props, las rutas, los Form Requests y los permisos de cada página.
    - Las necesidades de las vistas se anotan en `docs/frontend/backend-requests.md`. Codex no edita PHP.
- **Datos de demostración:** `Database\Seeders\DemoSeeder`, que también ejecuta `php artisan db:seed`. Reglas:
    - Solo carga datos ficticios.
    - Se niega a ejecutarse fuera de `local` o `testing`, y sobre una base que ya tenga clínica, sucursales o cuentas de demostración.
    - No guarda contraseñas: genera una aleatoria por ejecución y la imprime una sola vez.
    - Reemplaza la cuenta `test@example.com` del starter kit, que tenía contraseña fija.
- **Git:** una rama por agente. Si trabajan en paralelo, cada uno usa su `git worktree`, nunca la misma copia de trabajo.

## Alternativas consideradas

- **Todo en el `AGENTS.md` raíz:** mezcla las reglas de las vistas con las del backend y acerca el límite de 32 KiB. Se descartó.
- **Solo el `AGENTS.md` anidado:** puede no cargarse si Codex se inicia en la raíz. Se descartó.
- **`.codex/config.toml` en el proyecto:** solo se aplica si el proyecto es de confianza, y no hace falta para estas reglas. No se creó.
- **Comando artisan propio para los datos de demostración:** el mecanismo oficial de Laravel son los seeders. Se descartó.

## Consecuencias

- Cada página nueva del backend debe actualizar el contrato en `docs/frontend/README.md` en el mismo cambio.
- Que Codex respete el alcance depende de que siga sus instrucciones: la revisión del diff sigue siendo necesaria.
- Volver a cargar los datos de demostración exige vaciar la base, y eso es una operación destructiva que requiere autorización expresa.
