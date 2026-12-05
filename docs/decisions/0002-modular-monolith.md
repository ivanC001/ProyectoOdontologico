# 0002. Monolito modular con convenciones de Laravel

- **Estado:** Aceptada (05/12/2026)

## Contexto

El alcance futuro incluye unos 40 módulos (agenda, historia clínica, caja, inventario, facturación, etc.) desarrollados de forma progresiva por un equipo pequeño. Se buscan mantenibilidad, consistencia transaccional y bajo costo operativo.

## Decisión

Un único despliegue Laravel organizado por responsabilidades: Controllers delgados, Form Requests (validación y autorización), Actions (operaciones de negocio), Models, Policies, Enums, Events/Jobs cuando se justifiquen, y Services solo para lógica reutilizable. Se aplican SOLID, DRY, KISS y YAGNI de forma pragmática.

## Alternativas consideradas

- **Microservicios:** rechazada. Implica operación distribuida, consistencia eventual y despliegues múltiples sin una necesidad real.
- **Arquitectura hexagonal estricta / CQRS / event sourcing:** rechazada por ahora. Agrega capas e interfaces sin múltiples implementaciones.
- **Repositorio por modelo:** rechazada. Eloquent ya cumple ese rol.

## Consecuencias

- Las carpetas se crean cuando un módulo las necesita (sin clases vacías).
- Las transacciones de base de datos cubren las operaciones de varios pasos sin coordinación distribuida.
- Si un módulo crece mucho, puede agruparse en subcarpetas por dominio sin cambiar el modelo de despliegue.
