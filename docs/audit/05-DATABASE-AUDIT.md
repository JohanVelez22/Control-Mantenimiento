# 05 — Auditoría de Base de Datos e Integridad (Fase 3)

- **Motor local detectado:** MySQL (`127.0.0.1`, InnoDB)
- **Motor testing aislado:** SQLite `:memory:` (con `SqliteConnector` para compatibilidad `GREATEST()`)
- **Migraciones totales:** 68 (`app:verificar-migraciones`: **0 pendientes**, **0 duplicados** en 7 tablas verificadas).

## 1. Verificación de Integridad y Restricciones

- **Precisión monetaria:** Migración `2026_11_16_110200_unificar_precision_y_claves_contables.php` unificó montos críticos a `DECIMAL(12,2)`.
- **Unicidad y claves contables:**
  - `cierre_cajas.fecha` posee restricción `UNIQUE`.
  - `mantenimientos.id_orden`, `electronicas.id_orden`, `facturas.numero_factura`, `cotizaciones.codigo` sin duplicados verificados por `app:verificar-migraciones` y protegidos por `secuencias_documento`.
  - `facturas.estado` cuenta con restricción `CHECK` (`emitida`, `pendiente_pago`, `anulada`).
  - Relaciones financieras (`movimiento_cajas.abono_id`, `factura_id`, `parent_id`) usan `ON DELETE RESTRICT`.
- **Integridad de datos vivos (`system:audit`):**
  - 0 stocks negativos en almacén.
  - 0 facturas con valores negativos.
  - Cuadre exacto entre `facturas.total_documento` y suma de `factura_items`.
  - 0 movimientos de caja con monto negativo.

## 2. Hallazgos y Estado

| ID | Sev | Ubicación | Descripción | Estado |
|---|---|---|---|---|
| `DB-01` | **P0** | `MovimientoCajaController::anular()` | Anulación parcial de hijos omitía días cerrados con `continue` rompiendo integridad padre-hijo. | **Corregido y comprobado** |
| `DB-02` | **P1** | `CategoriaStockController::update()` | Cambio de `tipo` dejaba referencias huérfanas en `stocks`. | **Corregido y comprobado** |
| `DB-03` | **P2** | `database/migrations/2026_07_15_024237_create_cotizacion_items_table.php` | `cotizacion_items.item_id` sin índice ni FK explícita (polimórfica lógica según `tipo`). | **Documentado (bajo riesgo)** |
| `DB-04` | **P2** | `database/migrations/2026_06_25_145335_*` | `stocks.categoria` y `stocks.subcategoria` almacenadas como `VARCHAR` sin índice dedicado. | **Documentado (optimización futura)** |
| `DB-05` | **P3** | Claves foráneas `ON DELETE CASCADE` en entidades maestras | La aplicación no expone borrado físico (solo anulación lógica). Migrar a `RESTRICT` requiere ventana de mantenimiento planificada con respaldo. | **Decisión documentada** |
