# 15 — Reporte de Rendimiento y Escalabilidad (Fase 12)

## 1. Métricas Reales Medidas (Entorno Local de Desarrollo)

| Medición | Resultado Real | Condiciones |
|---|---|---|
| **Compilación Vite (producción)** | `2.46s` | `npm.cmd run build` (Vite `8.3.6`) |
| **Tamaño bundle `app.css`** | `83.86 kB` (`13.83 kB` gzip) | Minificado producción |
| **Tamaño bundle `glass.css`** | `259.41 kB` (`34.39 kB` gzip) | 16 parciales Liquid Glass minificados |
| **Tamaño bundle `app.js`** | `3.75 kB` (`1.53 kB` gzip) | Minificado producción |
| **Suite completa PHPUnit** | En validación final (línea base `807 tests`: `3m30s`, `150 MB` RAM) | PHP `8.4.28`, SQLite `:memory:` |
| **Rendimiento consultas (`RendimientoConsultasTest`)** | **PASS** | Validado por suite automatizada |

## 2. Impacto de Efectos Visuales y Optimizaciones Aplicadas
- **Fallback `backdrop-filter` y `prefers-reduced-motion`:** Añadidos en `_animations.css` para dispositivos con recursos gráficos limitados o preferencias de accesibilidad.
- **Caché de saldos de Dashboard:** Corregida invalidación automática al guardar/eliminar `MovimientoCaja` (`P1-5`).
- **N+1 eliminados:** `Factura::getCotizacionOrigenAttribute()`, `GuestController::dashboard()`, `MovimientoInventarioController::anularFactura()`, `<x-print-dropdown>` y 6 vistas PDF (`Configuracion::getGlobal()`).

## 3. Limitaciones de Medición (Transparencia)
- **Pruebas de carga concurrente multiusuario y Lighthouse en producción:** **NO VERIFICADO** en esta sesión (requieren despliegue en servidor objetivo con tráfico y hardware real).
- **Escalabilidad futura recomendada:** Paginar y aplicar `limiteExportacion()` a `ReporteFinancieroController::reporteAcumulado()` y consolidar sus consultas agregadas antes de superar decenas de miles de registros por rango.
