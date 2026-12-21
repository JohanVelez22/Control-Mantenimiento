# 22 — Changelog de Auditoría (`audit/production-readiness`)

- **Rama base:** `main` (`ae3c72a`)
- **Fecha:** 2026-12-19

## Seguridad y Dependencias
- **`composer.lock` (`P0-SEC-01`):** Actualizadas dependencias PHP dentro de restricciones semver compatibles (`laravel/framework` `13.40.0` → `13.48.0`, `symfony/*` `8.1.11` → `8.2.2`, `guzzlehttp/guzzle` `8.3.1` → `8.8.1`, `nesbot/carbon` `3.15.1` → `3.16.0`, `league/commonmark` `2.10.7` → `2.10.15`, `vlucas/phpdotenv` `5.8.0` → `5.8.1`, `laravel/pint` `1.32.1` → `1.33.0`, `phpunit/phpunit` `12.5.43` → `12.5.50`). **72 → 0 avisos en `composer audit`**.
- **`app/Http/Controllers/BackupController.php` & `config/backup.php` (`P1-SEC-01`, `P1-SEC-03`, `P2-SEC-05`):** Restringidas extensiones en `download()`/`destroy()` a `['sql', 'zip', 'gz']` bloqueando `manifiesto.json`; añadida protección Zip Bomb (máx. 5.000 archivos / 2 GB descomprimidos) en `restore()`; deshabilitado `gitUpdate()` por defecto en producción (`ALLOW_WEB_GIT_UPDATE=false`).
- **`app/Policies/MantenimientoPolicy.php`, `ElectronicaPolicy.php`, `app/Http/Controllers/GuestController.php` (`P1-SEC-02`):** Bloqueado acceso de `invitado` a órdenes anuladas y prohibido el enlace automático por correo para la cuenta compartida `invitado@tecnisystemas.com`; agregado `withSum('abonos')` y `limit(100)`.
- **`app/Http/Controllers/MantenimientoController.php`, `ElectronicaController.php` (`P3-SEC-01`):** Evitada consulta innecesaria del catálogo completo `Stock` cuando el usuario es `invitado`.
- **`app/Http/Controllers/UserController.php` (`P2-SEC-02`, `P2-SEC-06`, `P2-5`):** Rechazo de contraseñas en `PasswordsConocidas::es()`; validación `image|dimensions:max_width=4096,max_height=4096` en fotos; chequeo `config('session.driver') === 'database'` en `anular()`.
- **`routes/web.php` (`P2-5`):** Aplicado middleware `can:manage-caja` al recurso `conceptos`.
- **`public/.htaccess` (`P3-SEC-05`):** Ajustada regla CVE-2024-4577 para evitar falsos positivos 403 en búsquedas con `-d`/`-s`/`-u`/`-w`.
- **`.env.example` (`P4-03`):** Documentadas variables `APP_TRUSTED_HOSTS`, `BACKUP_PASSWORD` y `ALLOW_WEB_GIT_UPDATE`.

## Finanzas, Caja, Concurrencia y Base de Datos
- **`app/Http/Controllers/ProveedorController.php` (`P0-1`):** Excluidas facturas anuladas (`estado != 'anulada'`) en `$comprasTotales`, `$comprasPagadas` y `$saldoProveedor`.
- **`app/Http/Controllers/MovimientoCajaController.php` (`P0-2`, `P1-FIN-1`, `P3-8`):** Aborto y `rollBack()` si algún abono hijo afectado pertenece a un día cerrado; uso de `anulado_en_cascada = true` para no resucitar abonos anulados individualmente; validación de sobrepago en `motivoBloqueoReactivacion()`; verificación de efectivo in-transacción en `store()` y `storeAbono()`; validación `monto <= monto_total` en `store()`.
- **`app/Services/EfectivoCaja.php` (`P2-FIN-1`):** `verificarCambio()` ahora acepta `$fecha` para detectar efectivo negativo histórico en días pasados abiertos.
- **`app/Http/Controllers/ReporteController.php` (`P0-3`, `P2-FIN-2`):** Exclusión de productos inactivos (`Stock::activos()`) en valoración de inventario y filtro mensual unificado en `$queryDetallado`.
- **`app/Http/Controllers/ReporteFinancieroController.php` (`P2-FIN-3`):** Agregado `where('estado', 'activo')` en `reporteOperaciones()` y totales reales para exportaciones PDF de `solo_compras` y `solo_ventas`.
- **`app/Http/Controllers/CotizacionController.php` (`P0-4`, `P1-FIN-2`, `P2-FIN-4`):** Bloqueo `lockForUpdate()` en `update()`; revalidación de `CierreCajaGuard` dentro de transacción en `convertir()`; bloqueo de `rechazar()` en cotizaciones anuladas; normalización `Monto::parse()` + `decimal:0,2|max:9999999999.99`.
- **`app/Http/Controllers/MovimientoInventarioController.php` (`P1-1`, `P1-2`):** Reconsulta de `$movsCaja` con `lockForUpdate()` y `with('items.stock')` en `anularFactura()`; `before_or_equal:today`, `decimal:0,2`, `max` y mínimo 1 ítem en `updateFactura()`.
- **`app/Traits/HandlesStockAttach.php` (`P1-1`):** Revalidación de `$lockedModel->anulado` tras `lockForUpdate()`.
- **`app/Http/Controllers/CategoriaStockController.php` (`P1-6`):** Bloqueo de cambio de `tipo` si existen productos vinculados.
- **`app/Providers/AppServiceProvider.php` (`P1-5`):** Invalidación automática de caché `dashboard_saldos_caja_*` al guardar/eliminar `MovimientoCaja`.
- **`app/Models/Factura.php` (`P1-4`):** Eliminado N+1 en `getCotizacionOrigenAttribute()` cuando `cotizacion` está precargada como `null`.

## UI/UX, Accesibilidad, Print/PDF y Frontend Security
- **`resources/views/configuracion/index.blade.php` (`P1-UI-5`, `P2-UI-12`):** Eliminado DOM XSS en tabla y modales de respaldos (`escapeHtml` + delegación `data-backup-action`); añadido `.overflow-x-auto` a `.backup-table`.
- **`resources/js/app.js` (`P1-UI-2`):** Eliminado `tabIndex = -1` en toggle de contraseña y añadido `aria-pressed`.
- **`resources/css/glass/_forms.css` & `_animations.css` (`P1-UI-1`, `P1-UI-6`, `P2-UI-7`, `P2-UI-8`):** Preservado `:focus-visible` en checkboxes, radios y toggle de contraseña; mejorado contraste de placeholders (`#64748B`); añadidos `@media (prefers-reduced-motion: reduce)` y `@supports not (backdrop-filter)`.
- **`resources/views/layouts/app.blade.php` (`P1-UI-4`, `P2-UI-9`):** Añadido enlace skip-to-content, focus trap con `Tab` en modales `[role="dialog"]` y restauración de foco en `closeNotifModal()`.
- **`resources/views/components/modal.blade.php` & `print-dropdown.blade.php` (`P2-UI-11`):** `@once` en scripts de `<x-modal>`; `Configuracion::getGlobal()`, ARIA y ajuste responsive en `<x-print-dropdown>`.
- **`resources/views/layouts/print.blade.php` y 6 vistas PDF (`P2-UI-10`):** Corregido tamaño de `.grand-total` (`8.5pt`), fuente `'DejaVu Sans', sans-serif`, MIME SVG `image/svg+xml`, guardas de paginación `thead`/`tr` y `overflow-wrap: break-word`.

## Pruebas
- **`tests/Feature/ProductionReadinessAuditTest.php`:** Añadidas **17 pruebas** de regresión cubriendo todos los hallazgos críticos, altos y de endurecimiento de Ronda 2.

## Ronda 2 — Endurecimiento Adicional (RBAC, Concurrencia, SQL y WCAG)
- **`app/Services/AnulacionService.php` (`P2-SEC-03`):** Trazabilidad nominal del administrador autorizador en `registrarMotivo()` / `eventos` cuando un `tecnico` ejecuta operaciones delegadas con clave administrativa.
- **`app/Http/Controllers/StockController.php` & `ClienteController.php` (`P2-SEC-01`, `P1-1`):** Exigida clave administrativa a `tecnico` para modificar precios/utilidad en `Stock` o cambiar `Cliente.tipo_cliente`; revalidación post-lock de `$lockedStock->active`.
- **`app/Services/EfectivoCaja.php` (`P1-FIN-1`):** Añadido helper `EfectivoCaja::serializar()` con `GET_LOCK`/`RELEASE_LOCK` en MySQL para serializar operaciones concurrentes de efectivo físico.
- **`app/Http/Controllers/CierreCajaController.php` (`P3-5`):** `calcularDia()` consolidado a una sola consulta `selectRaw` agregada en SQL (sin hidratar modelos en memoria).
- **`app/Http/Controllers/ReporteFinancieroController.php` (`P1-3`, `P2-1`, `P1-4`):** Consolidación de ~20 consultas agregadas de `reporteAcumulado()` en agregados `selectRaw`, eager loading de `equipo.proveedor` y guarda `limiteExportacion()` en exportación PDF.
- **`app/Http/Controllers/MantenimientoController.php` & `ElectronicaController.php` (`P1-1`, `P2-3`):** Límite `costo` actualizado a `DECIMAL(12,2)` (`9999999999.99`) y revalidación post-lock de `anulado` en `update()`.
- **`app/Services/StockService.php` & `app/Models/CotizacionItem.php` (`P1-1`, `P2-4`):** `darDeBaja()` bloquea productos inactivos tras `lockForUpdate()`; `CotizacionItem` incorpora `Auditable` y recalcula `subtotal` siempre al guardar.
- **Accesibilidad y Seguridad Frontend (`P2-UI-8`, `P3-UI-14`, `P3-15`):** Contraste corregido en etiquetas cian (`#0E7490`) y etiquetas del sidebar oscuro (`#94A3B8`); `aria-expanded`/`aria-controls` en botón de menú móvil; `type="button"` en botones de notificación; `preconnect` de Google Fonts en `layouts/guest` y `layouts/consulta`; `rel="noopener noreferrer"` añadido a los 7 enlaces `target="_blank"` pendientes.
