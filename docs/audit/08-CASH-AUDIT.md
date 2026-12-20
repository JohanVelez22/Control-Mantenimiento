# 08 — Auditoría del Módulo de Caja y Cierre de Caja (Fase 6)

## 1. Conciliación y Fórmulas Verificadas

- **Separación Efectivo vs. Consignación:** Verificado en `CierreCaja::saldoInicialEfectivo()`, `CierreCajaController::calcularDia()` y `EfectivoCaja`. Todas las fórmulas de efectivo físico filtran estrictamente `tipo_pago = 'efectivo'`, `estado = 'activo'`, `anulado = false`. Las transferencias/consignaciones **nunca** contaminan el efectivo físico.
- **Saldo Esperado:** `efectivo_esperado = saldo_inicial + (efectivo_ingresos - efectivo_egresos)`.
- **Arrastre (`saldoInicialEfectivo`):** Parte del último `CierreCaja` previo (`efectivo_real_contado ?? efectivo_esperado`) más el neto de movimientos en efectivo activos entre `ultimo.fecha < fecha < fecha_objetivo`.
- **Diferencia de Arqueo:** `diferencia = round(efectivo_real_contado - efectivo_esperado, 2)` (`cuadrado` si `< 0.01`, `sobrante` si `> 0`, `faltante` si `< 0`).

## 2. Hallazgos Críticos y Altos Corregidos en Caja

| ID | Sev | Ubicación | Problema | Corrección Aplicada | Verificación |
|---|---|---|---|---|---|
| `P0-2` | **P0** | `MovimientoCajaController::anular()` | Saltaba abonos hijos en días cerrados con `continue` (dejando hijos activos bajo padre anulado); no usaba `anulado_en_cascada` (resucitando abonos anulados individualmente); `motivoBloqueoReactivacion()` no validaba sobrepago de factura. | Aborto y `rollBack()` si algún hijo afectado está en día cerrado; uso de `anulado_en_cascada = true` en cascada; validación `Factura::superaMonto()` en reactivación. | `ProductionReadinessAuditTest` (`2 tests PASS`) |
| `P1-FIN-1` | **P1** | `MovimientoCajaController::store()` y `storeAbono()` | `EfectivoCaja::verificarSalida()` solo se ejecutaba fuera de `DB::beginTransaction()`. | Re-verificación ejecutada dentro de `DB::beginTransaction()` antes del `create()`. | Verificado en código y suite completa |
| `P1-FIN-2` | **P1** | `CotizacionController::convertir()` | `CierreCajaGuard::fechaEstaCerrada($hoy)` solo se ejecutaba fuera de `DB::beginTransaction()`. | Re-verificación dentro de la transacción tras `lockForUpdate()`. | Verificado en código y suite completa |
| `P2-FIN-1` | **P2** | `EfectivoCaja::verificarCambio()` | Solo validaba `actual()` (hoy), permitiendo que anular un ingreso histórico dejara un día abierto pasado en efectivo negativo. | Acepta `?string $fecha` y valida `min(alCierreDe($fecha), actual())`. | `ProductionReadinessAuditTest` (`PASS`) |
| `P2-5` | **P2** | `routes/web.php:146` | Recurso `conceptos` estaba fuera del middleware `can:manage-caja`. | Agregado `->middleware('can:manage-caja')`. | Verificado |

## 3. Riesgo Residual Documentado

- En entornos con muy alta concurrencia simultánea de egresos en efectivo en MySQL bajo `REPEATABLE READ`, se recomienda añadir un lock consultivo (`GET_LOCK`) en `EfectivoCaja` si en el futuro operan múltiples cajeros simultáneos registrando salidas en efectivo en el mismo milisegundo (`P1-FIN-1` nota residual).
