# 0004. React + Inertia.js con el starter kit oficial de Laravel

- **Estado:** Aceptada (05/12/2026)

## Contexto

Se necesita una interfaz rica (agenda, odontograma y formularios clínicos), pero sin el costo de mantener una API separada y un cliente SPA independiente.

## Decisión

Starter kit oficial de Laravel para React: React + TypeScript (estricto) + Inertia.js + Tailwind CSS + shadcn/ui + Lucide, con autenticación de Laravel Fortify incluida en el kit (login, 2FA, passkeys y verificación de correo). Las rutas se tipan con Laravel Wayfinder. Se reutilizan los componentes y hooks del kit en lugar de reinstalarlos.

## Alternativas consideradas

- **API REST + SPA (JWT/Sanctum):** rechazada. Duplica la validación y la autorización, y obliga a mantener la gestión de tokens. Inertia usa sesiones y CSRF estándar.
- **Livewire / Blade:** viable, pero se prefirió el ecosistema React para componentes interactivos complejos (odontograma, agenda).
- **Breeze / Jetstream / autenticación propia:** rechazadas. El starter kit actual ya integra Fortify; mezclar sistemas de autenticación es un riesgo.

## Consecuencias

- Sin Redux, Axios ni librerías de formularios adicionales mientras Inertia sea suficiente.
- Wayfinder y Passkeys están en versión 0.x (autorizados por el usuario): revisar sus cambios en cada actualización.
- Inertia SSR está habilitado en el kit; para producción hay que decidir si se usa (`npm run build:ssr` y un proceso SSR) o se desactiva.
