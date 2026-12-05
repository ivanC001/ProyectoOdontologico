# 0001. Una sola clínica con múltiples sucursales

- **Estado:** Aceptada (05/12/2026)

## Contexto

El producto es para una clínica odontológica privada en Perú con sede principal y sucursales. Se necesitan pacientes e historias clínicas centralizados, configuración corporativa con particularidades por sucursal y reportes generales y por sucursal.

## Decisión

Una sola aplicación y una sola base de datos para **una única clínica**. La sucursal será una entidad de dominio (módulos futuros) y las operaciones (citas, pagos, caja, inventario) registrarán la sucursal responsable. Los usuarios tendrán acceso general o limitado a ciertas sucursales.

## Alternativas consideradas

- **Multi-tenant / SaaS** (columna `tenant_id` o base por cliente): rechazada. No hay múltiples empresas y agrega complejidad, riesgo de fugas entre tenants y costo operativo sin beneficio.
- **Base de datos por sucursal:** rechazada. Impide tener pacientes e historias centralizados y reportes consolidados.

## Consecuencias

- Prohibido introducir `TenantContext`, `organization_id`, subdominios por sucursal o paquetes de multi-tenancy.
- La autorización por sucursal se resolverá con políticas (Policies) sobre la relación usuario–sucursal.
- Si en el futuro el negocio cambiara a multiempresa, sería una decisión nueva que reemplazaría a esta.
