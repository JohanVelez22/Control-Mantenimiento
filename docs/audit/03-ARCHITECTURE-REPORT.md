# 03 — Reporte de Arquitectura y Calidad de Código (Fase 1)

- **Fecha:** 2026-12-19
- **Rama:** `audit/production-readiness`
- **Estilo de código (`Laravel Pint`):** `passed` (0 violaciones en todo el repositorio).

## 1. Evaluación Arquitectónica

El proyecto sigue una arquitectura MVC tradicional de Laravel 13 (`13.48.0`, PHP `8.4.28`) reforzada con una capa de servicios de dominio (`app/Services/`), políticas de autorización (`app/Policies/`), traits compartidos (`Auditable`, `CalculaCostoOrden`, `HandlesAbono`, `HandlesStockAttach`), helpers puros (`app/Support/Monto.php`, `CodigoConsulta.php`, `ManifiestoRespaldos.php`) y 7 middlewares personalizados.

### Fortalezas verificadas
- Separación clara de lógica crítica en servicios (`StockService`, `OrdenService`, `OrdenEstadoService`, `AnulacionService`, `EfectivoCaja`, `CierreCajaGuard`, `PosTicketService`).
- 9 Policies registradas centralmente en `AppServiceProvider::boot()` junto con 8 Gates explícitos.
- Cumplimiento del 100% de convenciones de estilo (`Laravel Pint`).
- Uso consistente de `DB::transaction()` y `lockForUpdate()` en secuencias atómicas (`secuencias_documento`) y movimientos de inventario/caja.

### Hallazgos de Arquitectura y Deuda Técnica

| ID | Sev | Ubicación | Descripción | Estado |
|---|---|---|---|---|
| `ARQ-AUD-01` | **P1** | `app/Models/Factura.php:66-80` | `getCotizacionOrigenAttribute()` ejecutaba consulta N+1 aun cuando `cotizacion` ya estaba precargada como `null`. | **Corregido y comprobado** |
| `ARQ-AUD-02` | **P1** | `app/Providers/AppServiceProvider.php:123-128` | Caché `dashboard_saldos_caja_*` nunca se invalidaba al crear/editar/anular `MovimientoCaja`. | **Corregido y comprobado** |
| `ARQ-AUD-03` | **P1** | `app/Http/Controllers/CategoriaStockController.php:53` | Cambiar `tipo` de categoría dejaba productos huérfanos en `stocks`. | **Corregido y comprobado** |
| `ARQ-AUD-04` | **P3** | `app/Http/Requests/` | Ausencia de clases Form Request dedicadas; las validaciones y normalizaciones viven inline en controladores. | **Pendiente (bajo riesgo)** |
| `ARQ-AUD-05` | **P3** | `BackupController.php` (1,071 líneas), `MovimientoInventarioController.php` (1,034 líneas), `MovimientoCajaController.php` (793 líneas), `ReporteFinancieroController.php` (714 líneas) | Controladores extensos que combinan orquestación HTTP con lógica de dominio/reportes. Candidatos a extracción gradual de servicios sin alterar comportamiento. | **Pendiente (deuda mantenibilidad)** |
| `ARQ-AUD-06` | **P3** | Varios controladores y vistas PDF | Llamadas directas a `Configuracion::first()` evitando la caché `Configuracion::getGlobal()`. Corregido en `<x-print-dropdown>` y en las 6 vistas PDF. | **Parcialmente corregido** |
