# 06 — Auditoría de Consultas SQL, Eloquent y Rendimiento (Fase 4)

## 1. Optimizaciones y Correcciones Aplicadas

| ID | Sev | Ubicación | Problema Detectado | Solución Aplicada | Estado |
|---|---|---|---|---|---|
| `SQL-01` | **P1** | `app/Models/Factura.php:66-80` | `getCotizacionOrigenAttribute()` disparaba N+1 cuando `cotizacion` estaba precargada como `null`. | Cortocircuito cuando `relationLoaded('cotizacion')` es verdadero. | **Corregido y comprobado** |
| `SQL-02` | **P1** | `app/Providers/AppServiceProvider.php:123-128` | `dashboard_saldos_caja_*` no se invalidaba al mutar `MovimientoCaja`. | Hook `saved`/`deleted` invalida `Cache::forget(...)`. | **Corregido y comprobado** |
| `SQL-03` | **P1** | `app/Http/Controllers/GuestController.php:30-44` | Faltaba `withSum('abonos')` (N+1 en cálculo de saldo) y límite de filas. | Agregado `withSum(['abonos' => ...], 'monto')` y `limit(100)`. | **Corregido y comprobado** |
| `SQL-04` | **P1** | `app/Http/Controllers/MovimientoInventarioController.php:505` | `anularFactura()` reconsultaba `$factura` sin `with('items.stock')`. | Agregado `with('items.stock')` antes de `lockForUpdate()`. | **Corregido y comprobado** |
| `SQL-05` | **P2** | `resources/views/components/print-dropdown.blade.php` y 6 vistas PDF | Consultas repetidas `Configuracion::first()` sin caché. | Reemplazado por `Configuracion::getGlobal()`. | **Corregido y comprobado** |
| `SQL-06` | **P3** | `app/Http/Controllers/MantenimientoController.php:82` y `ElectronicaController.php:134` | Consulta innecesaria de todo el catálogo `Stock` para usuarios `invitado`. | Se omite la consulta devolviendo `collect()` cuando es `invitado`. | **Corregido y comprobado** |

## 2. Oportunidades de Optimización Futura (No Bloqueantes)

- Consolidar las ~24 consultas agregadas de `ReporteFinancieroController::reporteAcumulado()` en 4 consultas `selectRaw` condicionales (una por tabla) y agregar paginación/límite de exportación (`P1-3` / `P2-1`).
- Reemplazar `->get()` en `CierreCajaController::calcularDia()` por una sola consulta `selectRaw` agregada en SQL (`P3-5`).
- Usar `select(['id', ...])` específico en selectores de formularios en lugar de `SELECT *` (`P4`).
- Nota: Las macros `whereDia`, `whereDesdeDia`, `whereHastaDia` y `whereMes` en `AppServiceProvider` ya utilizan rangos sobre índices (evitando `DATE(col)` / `MONTH(col)`), lo cual es una excelente práctica verificada.
