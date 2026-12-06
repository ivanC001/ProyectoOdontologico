# Solicitudes de las vistas al backend

Aquí se anotan las solicitudes al backend:

- Quien programa las vistas (Codex) anota lo que una pantalla necesita del backend y que hoy no existe.
- El backend (Claude Code) lo implementa, actualiza el contrato en [`README.md`](README.md) y marca la entrada como resuelta.

No se edita PHP desde el lado de las vistas.

## Cómo pedir algo

Copia la plantilla al final de la sección "Abiertas", con el siguiente número:

```markdown
### NNN — Título breve

- **Estado:** abierta
- **Página:** `pages/<módulo>/<vista>.tsx`
- **Necesito:** qué dato, acción o permiso falta.
- **Para qué:** qué ve o hace el usuario con eso.
- **Forma propuesta:** tipo TypeScript o nombre de la prop o la ruta (orientativo; el backend decide).
- **Mientras tanto:** qué hace la vista sin eso (por ejemplo, oculta el botón).
```

Estados posibles: `abierta`, `en curso` y `resuelta (commit)`.

## Abiertas

_Ninguna._

## Resueltas

### 001 — La prop `regional` de `clinic/edit` reemplaza la prop compartida

- **Estado:** resuelta (pendiente de commit). La registró el backend al documentar el contrato.
- **Página:** `pages/clinic/edit.tsx`
- **Problema:** `ClinicController::edit` enviaba una prop `regional` (país, zona, moneda y formatos) que **reemplazaba** la prop compartida `regional` (`locale`, `currencySymbol`…). En esa página, `useRegionalFormat()` recibía un objeto sin `locale`, así que "Última actualización" se formateaba con el idioma del navegador. En un navegador en inglés salía en orden MM/dd/aaaa.
- **Solución:** la prop de la página se llama ahora `regionalSettings` en el controlador, la página y la prueba.
- **Prueba de regresión:** `tests/Feature/Clinic/ClinicSettingsTest.php` comprueba que la página conserva la prop compartida (`regional.locale` y `regional.currencySymbol`).
