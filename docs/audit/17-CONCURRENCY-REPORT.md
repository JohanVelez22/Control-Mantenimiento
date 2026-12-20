# 17 — Reporte de Concurrencia, Estabilidad y Trazabilidad (Fases 14–15)

## 1. Controles de Concurrencia y Estabilidad Verificados

| Mecanismo | Implementación | Estado |
|---|---|---|
| **Idempotencia de formularios (doble clic)** | `App\Http\Middleware\IdempotenciaFormulario` (global en `web`, `Cache::add` atómico TTL 600s, liberación en error) | **Comprobado** |
| **Secuencias de documentos (`ORD-`, `ELC-`, `COT-`, `VTA-`, `CMP-`)** | `OrdenService::siguiente()` sobre tabla `secuencias_documento` con `lockForUpdate()` | **Comprobado** |
| **Deducción atómica de stock** | `StockService` con `lockForUpdate()` y bloqueo contra stock negativo | **Comprobado** |
| **Bloqueo de días cerrados** | `CierreCajaGuard::fechaEstaCerrada()` con `sharedLock()`; revalidado dentro de transacción ahora también en `CotizacionController::convertir()` (`P1-FIN-2`) | **Corregido y comprobado** |
| **Verificación de efectivo in-transacción** | Revalidado dentro de `DB::beginTransaction()` en `MovimientoCajaController::store()` y `storeAbono()` (`P1-FIN-1`) | **Corregido y comprobado** |
| **Edición concurrente de cotizaciones** | `CotizacionController::update()` ahora adquiere `lockForUpdate()` y revalida `estado === 'pendiente' && !anulado` (`P0-4`) | **Corregido y comprobado** |
| **Repuestos sobre órdenes anuladas concurrentemente** | `HandlesStockAttach` revalida `if ($lockedModel->anulado)` tras `lockForUpdate()` (`P1-1`) | **Corregido y comprobado** |
| **Anulación de facturas con movimientos de caja** | `MovimientoInventarioController::anularFactura()` reconsulta `$movsCaja` con `lockForUpdate()` dentro de la transacción (`P1-1`) | **Corregido y comprobado** |
| **Modo mantenimiento durante restauración** | `ModoRestauracion` + `BloqueoPorRestauracion` middleware | **Comprobado** |

## 2. Trazabilidad y Auditoría de Operaciones (Fase 15)
- **Trait `Auditable`:** Registra `usuario`, `acción`, `modelo`, `registro_id`, `valores_anteriores`, `valores_nuevos`, `fecha/hora`, `IP` y `motivo` (obligatorio en anulaciones vía `AnulacionService::exigirMotivo()`).
- **Protección de datos sensibles en logs:** `Auditable::MASCARA` oculta `password`, `remember_token`, `email`, `identificacion`, `telefono`, `movil` y `direccion`.
- **Preservación de auditoría en restauraciones:** `BackupController::preservarEventos()` conserva el historial de `eventos` incluso al restaurar un respaldo antiguo.
- **Rotación de logs:** Soportada vía `LOG_STACK=daily` y `LOG_DAILY_DAYS=14` (verificar en `.env` de producción).
- **Mejora recomendada (`P2-SEC-03`):** Registrar en `Evento` el ID del administrador cuya clave autorizó una operación sensible ejecutada por un `tecnico`.
