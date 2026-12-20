# 07 — Auditoría Financiera, Matemática y Contable (Fase 5)

- **Moneda:** Peso Colombiano (`COP`), columnas `DECIMAL(12,2)`, comparaciones de sobrepago en centavos enteros (`(int) round($val * 100)`), normalización centralizada en `App\Support\Monto::parse()`.

## 1. Fórmulas Verificadas Independientemente

| Operación | Fórmula / Regla | Precisión | Ejemplo Manual | Resultado Sistema | Diferencia | Estado |
|---|---|---|---|---|---|---|
| **Saldo Factura** | `max(0, total_documento - total_pagado)` con `total_pagado = SUM(movs activos del mismo tipo)` | `DECIMAL(12,2)` / centavos | Doc `$500.000`, Pagos `$200.000` → Saldo `$300.000` | `$300.000` | `0` | **Comprobado** |
| **Saldo Proveedor (`ProveedorController::show`)** | `SUM(total_documento) - SUM(total_pagado)` de compras con `estado != 'anulada'` | `DECIMAL(12,2)` | Activa `$500k` (pagado `$200k`) + Anulada `$900k` → Saldo `$300k` | `$300k` (antes `$1.200k`) | `0` | **Corregido y comprobado** |
| **Costo Mínimo Orden** | `round(max(total_abonado, SUM(round(qty * precio_unitario, 2))), 2)` | `DECIMAL(12,2)` | Repuestos `$150k`, Abonado `$100k` → Mín `$150k` | `$150k` | `0` | **Comprobado** |
| **Costo Promedio Ponderado** | `round((exist * costoAct + qty * precioUnit) / (exist + qty), 2)` | `DECIMAL(12,2)` | `10*$10k + 10*$20k / 20 = $15k` | `$15k` | `0` | **Comprobado** |
| **Utilidad Bruta Ventas** | `SUM(cantidad * (precio_unitario - costo_unitario))` usando snapshot histórico | `DECIMAL(12,2)` | `2 * ($15k - $10k) = $10k` | `$10k` | `0` | **Comprobado** |
| **Valoración Inventario (`ReporteController`)** | `SUM(cantidad * precio_compra)` y `SUM(cantidad * (precio_venta - precio_compra))` solo `Stock::activos()` | `DECIMAL(12,2)` | Activo `10*$10k` + Inactivo `100*$50k` → `$100k` | `$100k` (antes `$5.100k`) | `0` | **Corregido y comprobado** |
| **Control de Sobrepago** | `(int) round($monto * 100) > (int) round($tope * 100)` | Centavos enteros | Pago `$100.000,01` sobre `$100.000,00` → Rechazado | Rechazado | `0` | **Comprobado** |

## 2. Hallazgos Financieros Corregidos

1. **`P0-1` (`ProveedorController::show`):** Excluidas facturas anuladas del cálculo de compras totales y saldo por pagar al proveedor.
2. **`P0-3` (`ReporteController::index`):** Excluidos productos inactivos (`active = false`) de la valoración de inventario y utilidad esperada; unificado filtro mensual entre tabla detallada, tarjetas y exportaciones.
3. **`P2-FIN-3` (`ReporteFinancieroController::reporteOperaciones`):** Agregado `where('estado', 'activo')` en ingresos/egresos y corregidos totales de exportación PDF para `solo_compras` y `solo_ventas`.
4. **`P2-FIN-4` (`CotizacionController`):** Aplicado `Monto::parse()` + `decimal:0,2|max:9999999999.99` en `store()` y `update()` para evitar errores de interpretación de separadores de miles `es-CO`.
5. **`P2-FIN-5` (`MovimientoInventarioController::updateFactura`):** Bloqueadas fechas futuras (`before_or_equal:today`), precisión `decimal:0,2`, `max:9999999999.99` y facturas con 0 ítems.
6. **`P3-8` (`MovimientoCajaController::store`):** Validado `monto <= monto_total` cuando `monto_total > 0`.
