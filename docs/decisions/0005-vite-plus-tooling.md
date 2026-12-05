# 0005. Vite+ (Oxlint/Oxfmt) en lugar de ESLint + Prettier

- **Estado:** Aceptada (05/12/2026)

## Contexto

La especificación del módulo 00 pedía ESLint y Prettier. El starter kit oficial de React actual ya no los incluye: usa **Vite+** (`vite-plus` 1.8), que integra lint con tipos (Oxlint) y formato (Oxfmt), incluido el orden de clases de Tailwind, mediante `npm run check` / `npm run check:fix`.

## Decisión

Mantener Vite+ tal como viene en el kit (aprobado por el usuario). La configuración está en `vite.config.ts` (`lint` con `typeAware` y `denyWarnings`, y `fmt`). TypeScript se verifica con `npm run types:check` (`tsc --noEmit`).

## Alternativas consideradas

- **Añadir ESLint + Prettier:** rechazada. Duplica herramientas con reglas potencialmente contradictorias y más dependencias que mantener.
- **Reemplazar Vite+ por ESLint + Prettier:** rechazada. Implica alejarse del starter kit oficial.

## Consecuencias

- Un solo comando de calidad para el frontend; la CI ejecuta `npm run check`.
- Los componentes generados de shadcn/ui (`components/ui/*`) y los archivos de Wayfinder están excluidos del lint y el formato, como en el kit.
