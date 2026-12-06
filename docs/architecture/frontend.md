# Frontend

## Stack

React 19.3 + TypeScript 5.9 (modo estricto) + Inertia 3.11 + Tailwind CSS 4.3 + shadcn/ui + Lucide, compilado con Vite+ 1.8 ([ADR 0004](../decisions/0004-react-inertia.md), [ADR 0005](../decisions/0005-vite-plus-tooling.md)). Rutas tipadas generadas por Laravel Wayfinder (`resources/js/routes`, `resources/js/actions`, no versionadas).

No se añadieron Redux, Axios, librerías de formularios ni gestores de estado global: Inertia (`<Form>`, `usePage`) cubre las necesidades actuales.

## Sistema de diseño

Los tokens están en `resources/css/app.css` (`:root` y `.dark`) y se exponen como utilidades de Tailwind (`bg-primary`, `text-muted-foreground`, `bg-success-soft`, `bg-sidebar`, `shadow-card`…). **Los componentes no deben usar colores directos.**

### Paleta y contraste (WCAG 2.2 AA, verificado)

| Token                                          | Claro                                         | Oscuro                                        | Uso / contraste                                                                                                |
| ---------------------------------------------- | --------------------------------------------- | --------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| `primary`                                      | `#103D43`                                     | `#3DBDAF`                                     | Botones principales. Blanco sobre `#103D43`: 11.86:1.                                                          |
| `brand-secondary`                              | `#169E91`                                     | `#3DBDAF`                                     | Anillos de foco, indicadores y decoración (3.32:1 ≥ 3:1 para UI). **No usar con texto blanco** (3.32:1 < 4.5). |
| `brand-secondary-strong`                       | `#0B6B62`                                     | `#8FDCD2`                                     | Enlaces y texto en turquesa: 6.38:1.                                                                           |
| `brand-accent`                                 | `#C4A574`                                     | `#D6BC8E`                                     | Detalles dorados. **Solo con texto oscuro** (`#172B35` sobre dorado: 6.27:1; blanco: 2.34:1 ✗).                |
| `brand-accent-strong`                          | `#8A6A33`                                     | `#D6BC8E`                                     | Dorado como texto: 5.01:1.                                                                                     |
| `background` / `card`                          | `#F5F7FA` / `#FFFFFF`                         | `#0B1A1F` / `#10252B`                         |                                                                                                                |
| `foreground`                                   | `#172B35`                                     | `#E8EEF1`                                     | 13.65:1 / 15.17:1.                                                                                             |
| `muted-foreground`                             | `#5B6B7F`                                     | `#9AAFB8`                                     | **Ajustado:** el `#64748B` propuesto daba 4.43:1 sobre el fondo (< 4.5).                                       |
| `input` (bordes de campos)                     | `#7D8CA0`                                     | `#56777F`                                     | **Ajustado** a ≥ 3:1 (el gris claro propuesto daba 2.56:1).                                                    |
| `border` (separadores)                         | `#E2E8F0`                                     | `#1F3A42`                                     | Decorativo.                                                                                                    |
| `success` / `warning` / `destructive` / `info` | `#15803D` / `#B45309` / `#B91C1C` / `#0369A1` | `#4ADE80` / `#FBBF24` / `#DC2626` / `#38BDF8` | ≥ 5:1 sobre blanco. Variantes `*-soft` para fondos.                                                            |
| `sidebar`                                      | `#103D43`                                     | `#071418`                                     | Texto `#E6F0F1` (10.22:1), etiquetas `#A9C9CC` (6.73:1), indicador activo dorado.                              |

Radio base de 0.625rem; sombras `shadow-card` y `shadow-elevated`.

### Tipografía

**Inter** (interfaz, 400 a 700) y **Manrope** (títulos `h1` a `h3` y la utilidad `font-display`, 600 y 700). Se instalan desde npm (`@fontsource/*`) y se integran con el proveedor `fontsource()` de `laravel-vite-plugin`: **no hay peticiones externas** ni al compilar ni en ejecución. Subconjunto `latin`, que cubre á, é, í, ó, ú, ñ, ü, ¿ y ¡.

### Temas

Claro, oscuro y "según el sistema" (`hooks/use-appearance.tsx` del starter kit): la preferencia se guarda en `localStorage` y en una cookie para que el servidor la aplique en el primer render. El icono del selector de tema se alterna con CSS (`dark:`) para evitar diferencias de hidratación con SSR.

## Layouts

- **Administrativo** (`layouts/app/app-sidebar-layout.tsx`): sidebar colapsable (modo icono, menú móvil tipo _sheet_) y header con botón del sidebar, breadcrumbs, título en móvil, selector de sucursal (`BranchSwitcher`), selector de tema y menú de usuario.
- **Autenticación** (`layouts/auth/auth-split-layout.tsx`): panel de marca en pantallas grandes y formulario centrado en todos los tamaños, sin imágenes externas.
- **Público** (`layouts/public-layout.tsx`): header fijo, navegación por secciones, menú móvil, enlace de salto al contenido y footer.

## Navegación administrativa

`resources/js/lib/navigation.ts` define los grupos. Un módulo **sin `href`** se muestra deshabilitado con la etiqueta "Pronto" y nunca es un enlace (no hay 404). Para habilitar un módulo, se añade su ruta de Wayfinder: si la ruta no existe, TypeScript no compila.

## Componentes compartidos (`components/shared`)

`PageContainer`, `PageHeader` (único `<h1>` de la página), `EmptyState`, `FormField` (asocia etiqueta, ayuda y error mediante `aria-describedby` y `aria-invalid`), `StatusMessage` (`role="status"`), `ThemeToggle` y `UserMenu`. `InputError` usa `role="alert"`. Módulos 01–02: `ClinicLogo`, `ConfirmDialog`, `WeeklyScheduleEditor` (tramos por día; los nombres de los campos siguen el orden por día para que coincidan con las claves de error del servidor) y `ScheduleSummary`; además, `components/ui/table.tsx` (shadcn/ui). `LoadingState` todavía no tiene un uso real.

## Navegación según permisos

Un elemento de `lib/navigation.ts` puede declarar `can` (una clave de `auth.can`: `manageClinic`, `manageBranches`, `manageUsers`, `manageRoles` o `viewAudit`). `NavMain` lo oculta si el usuario no tiene esa capacidad. Solo afecta a la visibilidad: el backend responde 403 de todos modos. El header incluye `BranchSwitcher` (sucursal de trabajo; datos en la prop compartida `branchContext`).

## Convenciones de props

- Una página **no** debe declarar props con el mismo nombre que una prop compartida (`name`, `clinic`, `auth`, `regional`…): la de la página la reemplaza. Ejemplo: `clinic/edit` usa `clinicData` y `regionalSettings`.
- Los formularios con campos no controlados (`defaultValue`) llevan una `key` derivada de los datos del servidor, para mostrar los valores normalizados después de guardar.

## Formato regional

`lib/format.ts` y `hooks/use-regional-format.ts`: `formatDate` (dd/MM/yyyy), `formatTime` (HH:mm), `formatDateTime`, `formatLongDate`, `formatCivilDate` (fechas sin zona horaria) y `formatCurrency` (`S/ 1,250.00`). La configuración llega del backend como la prop compartida `regional`.

## Accesibilidad

`lang="es-PE"`, foco visible (`ring`), navegación por teclado (los componentes Radix y los elementos deshabilitados del menú siguen siendo enfocables con `aria-disabled`), estados que no dependen solo del color (icono + texto), etiquetas en todos los campos y textos ocultos para lectores de pantalla en español, y `prefers-reduced-motion` respetado globalmente.
