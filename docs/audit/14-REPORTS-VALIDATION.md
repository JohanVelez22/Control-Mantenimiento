# 14 — Validación de Reportes, Exportaciones e Impresión (Fase 11)

## 1. Controles Verificados

- **Inyección de Fórmulas CSV / Excel:** Protegido globalmente mediante `App\Exports\SafeValueBinder` registrado en `config/excel.php:16` y helper `TextoExcel`.
- **Coherencia Pantalla ↔ Excel ↔ PDF:** Verificada por `ReporteDiarioExportCoincideTest`, `ReportesTotalesCoherentesTest`, `DocumentosExportacionTest`, `MediaHojaFirmasTest`, `PlantillaA4HojaCompletaTest` y `ProductionReadinessAuditTest`.
- **Diseño de Impresión:** Independiente de efectos Liquid Glass (`layouts/print.blade.php`, `layouts/print_pos.blade.php` y `_print.css`).

## 2. Correcciones Aplicadas en Reportes e Impresión

| ID | Archivo | Problema Detectado | Corrección Aplicada | Estado |
|---|---|---|---|---|
| `REP-01` | `app/Http/Controllers/ReporteController.php` | Tabla detallada y exportaciones mostraban histórico completo al entrar sin `?mes`, mientras tarjetas y pie PDF mostraban el mes actual; inventario incluía inactivos. | Filtro `whereMes` aplicado siempre a `$queryDetallado` y `Stock::activos()` en valoración de inventario. | **Corregido y comprobado** |
| `REP-02` | `app/Http/Controllers/ReporteFinancieroController.php` | `reporteOperaciones` omitía `estado='activo'` en caja y exportaba totales `$0` en PDF para `solo_compras` y `solo_ventas`. | Agregado `where('estado', 'activo')` y cálculo real de `total_ingresos`/`total_egresos` sobre registros activos. | **Corregido y comprobado** |
| `REP-03` | `resources/views/layouts/print.blade.php` | `.totals tr.grand-total td` tenía `6.5pt` (más pequeño que subtotales `7.5pt`) y faltaba `overflow-wrap: break-word`. | Ajustado a `8.5pt` y agregado `overflow-wrap: break-word; word-break: break-word;`. | **Corregido y comprobado** |
| `REP-04` | 6 vistas PDF (`reportes/pdf`, `reportes_financieros/pdf_diario`, `pdf_acumulado`, `mantenimientos/pdf`, `electronicas/pdf`, `stocks/pdf_reportes`) | Fuente `sans-serif` (Helvetica sin UTF-8 completo en DomPDF), MIME SVG inválido (`data:image/svg`), sin `thead { display: table-header-group }`, sin `tr { page-break-inside: avoid }`, sin `break-word` y margen duplicado en `reportes/pdf`. | Migrado a `'DejaVu Sans', sans-serif`, MIME `image/svg+xml` / `image/jpeg`, guardas de paginación de tabla, `break-word`, `Configuracion::getGlobal()` y margen limpio `@page`. | **Corregido y comprobado** |
