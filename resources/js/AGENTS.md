# Guía para agentes que programan las vistas

Aplica a quien trabaje en la interfaz (`resources/js`, `resources/css`), en particular a **Codex**. Complementa el `AGENTS.md` de la raíz: sus reglas siguen vigentes.

Antes de empezar lee [`docs/frontend/README.md`](../../docs/frontend/README.md) (flujo de trabajo y contrato de cada página) y [`docs/architecture/frontend.md`](../../docs/architecture/frontend.md) (sistema de diseño).

## Qué puedes modificar

**Sí:**

- `resources/js/pages`, `resources/js/components` (salvo `ui`, ver abajo), `resources/js/layouts`, `resources/js/hooks` y `resources/js/lib`.
- `resources/css/`. Los tokens de color existentes en `app.css` no se cambian sin acuerdo, porque su contraste está verificado.
- `resources/js/types/ui.ts` y `resources/js/types/navigation.ts`, y los tipos locales de un componente.
- `docs/frontend/` (solicitudes al backend y notas de vistas).

**No:**

- Backend: `app/`, `routes/`, `database/`, `config/`, `bootstrap/`, `tests/`, `composer.*` y `.env*`.
- Código generado por Wayfinder (`resources/js/actions`, `resources/js/routes` y `resources/js/wayfinder`). No se versiona y se regenera.
- **Contrato de datos:** `resources/js/types/{auth,branch,clinic,regional,global.d}.ts` describen las props que envía el backend. Solo cambian junto con el backend.
- **Nombres y rutas de las páginas.** El controlador renderiza `Inertia::render('users/form')`, y las pruebas PHP comprueban ese nombre. Mover o renombrar una página requiere una solicitud al backend.
- `components/ui/*` son componentes de shadcn/ui. Si falta uno, agrégalo con su CLI oficial (`npx shadcn@latest add <componente>`) e informa las dependencias que añade. No reescribas los existentes.
- `package.json`: no agregues dependencias sin justificarlas y sin autorización del usuario. No uses Redux, Axios, React Query, librerías de formularios ni estado global: Inertia (`<Form>`, `usePage`, `router`) cubre esas necesidades.

Si una vista necesita algo del backend (un dato, una acción, un permiso), **no edites PHP**. Regístralo en [`docs/frontend/backend-requests.md`](../../docs/frontend/backend-requests.md) y sigue con lo que ya existe, por ejemplo ocultando el elemento.

## Convenciones de Inertia y rutas

- **Página = archivo** `resources/js/pages/<módulo>/<vista>.tsx` con `export default`. El layout lo decide `app.tsx` según el prefijo:
    - `public/*`: PublicLayout.
    - `auth/*`: AuthLayout, con `Page.layout = { title, description }`.
    - `settings/*`: AppLayout + SettingsLayout.
    - `error`: sin layout.
    - Resto: AppLayout, con `Page.layout = { breadcrumbs: [...] }`, o `setLayoutProps()` si las migas dependen de las props.
- **Rutas siempre con Wayfinder** (`@/routes/...`). Nunca escribas URLs a mano. En formularios usa `<Form {...update.form(id)}>`; en enlaces, `<Link href={show(id)}>`; en acciones sueltas, `router.patch(updateStatus.url(id), datos)`. Ejemplos: `pages/branches/form.tsx` y `pages/users/form.tsx`.
- **Props compartidas** (`usePage().props`): `name`, `clinic`, `auth` (`user` y `can`), `branchContext`, `regional` y `sidebarOpen`, tipadas en `types/global.d.ts`. Una página **nunca** declara una prop con uno de esos nombres, porque la reemplazaría. Por eso `clinic/edit` usa `clinicData` y `regionalSettings`.
- **Formularios no controlados** (`defaultValue`): pon `key={JSON.stringify(datosDelServidor)}` en el `<Form>` para que muestren los valores normalizados después de guardar.
- **Errores de validación:** llegan con las claves de los campos del Form Request (`errors.ruc`, `errors['branch_ids.0']`). Muéstralos con `FormField` (`error={errors.campo}`).
- **Mensajes de éxito:** el backend envía `Inertia::flash('toast', …)` y el layout los muestra solo (`hooks/use-flash-toast.ts`). No los repitas en la página.
- **Permisos:** `auth.can.*` y los flags de cada página (`canUpdate`, `canChangeStatus`…) solo deciden qué se muestra. El backend siempre responde 403. Con `canUpdate` en falso, muestra la vista en modo de solo lectura (`<fieldset disabled>`).
- **Sucursal activa:** `branchContext.current`. Las vistas operativas futuras deben mostrar en qué sucursal se registra la operación.
- **SSR seguro:** no leas `window`, `document` ni `localStorage` durante el render (hazlo en `useEffect`). Tampoco generes en el render valores distintos entre servidor y cliente, como la hora actual o números aleatorios.

## Diseño visual

- **Solo tokens:** `bg-primary`, `text-muted-foreground`, `bg-success-soft text-success`, `border-input`, `shadow-card`… Nada de hexadecimales, `style={{ color }}` ni colores de la paleta de Tailwind (`text-gray-500`, `bg-teal-600`). Si una vista necesita colores que no existen (por ejemplo, la identidad propia del sitio público), defínelos como tokens en `app.css`, con su variante oscura y contraste verificado.
- **Contraste (WCAG 2.2 AA):**
    - Nunca uses texto blanco sobre `brand-secondary` (no alcanza el contraste).
    - `brand-accent` solo lleva texto oscuro.
    - Para texto turquesa o dorado usa `text-brand-secondary-strong` o `text-brand-accent-strong`.
- **Estados con icono y texto**, nunca solo con color. Iconos de `lucide-react`: los decorativos con `aria-hidden="true"` y los botones de solo icono con `aria-label` o texto `sr-only`.
- **Reutiliza `components/shared`** antes de crear algo nuevo:
    - Estructura: `PageContainer`, `PageHeader` (único `<h1>`, con `actions`) y `EmptyState`.
    - Formularios y avisos: `FormField` (asocia etiqueta, ayuda y error) y `StatusMessage`.
    - Confirmaciones: `ConfirmDialog`, obligatorio para acciones irreversibles o de desactivación.
    - Horarios: `WeeklyScheduleEditor` y `ScheduleSummary`.
    - Otros: `ClinicLogo` y `BranchSwitcher`.
    - Si un patrón se repite en dos o más páginas, extráelo a `components/shared`.
- **Tablas:** `Card` + `Table` con columnas que se ocultan según el ancho del contenedor (`@container`, `hidden @xl:table-cell`), como en `pages/users/index.tsx`. El dato oculto debe seguir visible en otra parte de la fila o en la ficha.
- **Responsive** desde 360 px, sin scroll horizontal de la página. Revisa los temas claro y oscuro.
- **Teclado y foco:** todo se usa con teclado y el foco es visible (`focus-visible:ring`). Respeta `prefers-reduced-motion`.
- **Texto visible en español (es-PE)**, incluidos `aria-label`, `title`, `placeholder` y los estados vacíos. Código en inglés.
- **Formato regional:** usa `useRegionalFormat()`:
    - `date`, `time`, `dateTime` y `longDate` para instantes (UTC, mostrados en America/Lima).
    - `civilDate` para columnas `DATE`.
    - `currency` para importes (`S/ 1,250.00`).
    - No uses `toLocaleString` ni formatos propios.
- **Navegación:** `lib/navigation.ts`. Un módulo sin `href` aparece como "Pronto". `can` oculta el elemento sin permiso.
- **Sin datos inventados:** nunca datos reales ni estadísticas ficticias en la interfaz. Lo que aún no existe se muestra como "no disponible".
- **Referencia visual:** `docs/Proyecto_Odontologico_Completo/docs/assets/*.png` (si existe) contiene prototipos esquemáticos, no pantallas definitivas. Se siguen en estructura, no en colores: mandan los tokens.

## Comandos

Ejecútalos desde la raíz del repositorio:

| Para qué                                   | Comando                                                                     |
| ------------------------------------------ | --------------------------------------------------------------------------- |
| Tipos                                      | `npm run types:check`                                                       |
| Lint y formato (Oxlint + Oxfmt)            | `npm run check` (corrige con `npm run check:fix` o `npx vp fmt <archivos>`) |
| Compilación                                | `npm run build`                                                             |
| Faltan `@/routes/...` o cambió una ruta    | `php artisan wayfinder:generate --with-form`                                |
| Pruebas del backend (si hay PHP y la base) | `php artisan test --compact`                                                |

Para ver la aplicación en el navegador hacen falta PostgreSQL (`.\database\postgres\local-server.ps1 start`), el servidor (`php artisan dev`) y datos ficticios (`php artisan db:seed`, ver `docs/frontend/README.md`). Normalmente lo prepara el usuario. Si tú no puedes levantarlo, dilo en tu informe.

## Definición de terminado (por vista)

1. `npm run types:check`, `npm run check` y `npm run build` terminan sin errores.
2. Están cubiertos los estados: con datos, vacío, enviando (`processing`), errores de validación, solo lectura y sin permiso (el elemento oculto en la navegación).
3. La vista funciona con teclado, en móvil y escritorio, y en temas claro y oscuro.
4. Tu informe incluye:
    - Los archivos modificados.
    - Los comandos ejecutados y su resultado real.
    - Lo que **no** verificaste (por ejemplo, la revisión visual).
    - Las solicitudes al backend que dejaste.

No declares verificado algo que no ejecutaste.
