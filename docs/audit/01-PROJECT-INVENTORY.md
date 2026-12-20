# 01 — Inventario del Proyecto

- **Repositorio:** `johanvelez22/control-mantenimiento` (WolfCore System / Tecni-Systemas)
- **Commit base:** `ae3c72a` (`main`)
- **Rama de auditoría:** `audit/production-readiness`

## 1. Stack Tecnológico Verificado

| Componente | Versión Detectada | Origen / Notas |
|---|---|---|
| **PHP** | `8.4.28` (NTS x64, Zend OPcache) | WolfCore Dev (`etc/php/8.4/php.ini`) |
| **Laravel Framework** | `13.40.0` | `composer.json` (`^13.30.0`), `artisan --version` |
| **Composer** | `2.11.3` | WolfCore Dev |
| **Node.js** | `v26.13.1` | Sistema |
| **NPM** | `11.20.0` | Sistema |
| **Vite** | `8.3.6` (`laravel-vite-plugin ^3.0.0`) | `package.json` / `vite build` |
| **Tailwind CSS** | `3.4.17` + PostCSS `8.5.19` + Autoprefixer `10.5.4` | `package.json` |
| **Base de datos (local)** | MySQL (`127.0.0.1`) | `artisan about` |
| **Base de datos (testing)** | SQLite `:memory:` (`phpunit.xml`) | Aislada |
| **PDF / Excel** | `barryvdh/laravel-dompdf ^3.1`, `maatwebsite/excel ^3.1` | `composer.json` |
| **Librerías Frontend** | `chart.js 4.6.1`, `flatpickr 4.6.13`, `tom-select 2.3.1` | `package.json` (sincronizadas a `public/vendor` vía `scripts/copy-vendor.mjs`) |
| **Testing & Calidad** | `phpunit/phpunit 12.5.43`, `laravel/dusk ^8.7`, `laravel/pint ^1.27` | `composer.json` (dev) |

### Extensiones PHP Activas
`bcmath`, `calendar`, `ctype`, `curl`, `date`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `intl`, `json`, `libxml`, `mbstring`, `mysqli`, `mysqlnd`, `openssl`, `pcre`, `PDO`, `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`, `pgsql`, `Phar`, `random`, `readline`, `Reflection`, `session`, `SimpleXML`, `sodium`, `SPL`, `sqlite3`, `standard`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `Zend OPcache`, `zip`, `zlib`.

## 2. Métricas de Estructura del Código

| Categoría | Cantidad | Ubicación |
|---|---:|---|
| Controladores HTTP | 28 | `app/Http/Controllers/` |
| Modelos Eloquent | 20 | `app/Models/` |
| Servicios de Dominio | 7 | `app/Services/` |
| Policies de Autorización | 9 | `app/Policies/` |
| Middlewares Personalizados | 7 | `app/Http/Middleware/` |
| Clases de Exportación Excel | 8 | `app/Exports/` |
| Comandos Artisan Propios | 11 | `app/Console/Commands/` |
| Helpers / Support / Traits / Rules | 14 | `app/Support/`, `app/Traits/`, `app/Helpers/`, `app/Rules/` |
| Migraciones de BD | 68 | `database/migrations/` |
| Vistas Blade | 118 | `resources/views/` |
| Parciales CSS Liquid Glass | 16 | `resources/css/glass/` |
| Suites de Pruebas | 95 archivos (8 Unit, 77 Feature, 2 Integration, 8 Browser) | `tests/` |

## 3. Inventario de Módulos Funcionales

1. **Autenticación y Seguridad de Cuenta:** `AuthController`, `PasswordController`, `RequirePasswordChange`, bloqueo por intentos, cambio obligatorio de contraseña, rotación de sesión y `remember_token`.
2. **Dashboard y Notificaciones:** `DashboardController`, `NotificacionesComposer`, gráficas Chart.js, KPIs operativos y financieros.
3. **Panel de Invitado / Consulta Pública Controlada:** `GuestController`, consultas restringidas de mantenimientos y electrónicas con throttling y código de consulta (`CodigoConsulta`).
4. **Clientes y Ubicación (Colombia):** `ClienteController`, `Cliente`, `ClientePolicy`, `ColombiaHelper` (departamentos/municipios).
5. **Equipos:** `EquipoController`, `Equipo`, altas, edición, anulación, bajas y reactivación.
6. **Técnicos:** `TecnicoController`, `Tecnico`, asignación y precios/comisiones.
7. **Inventario (Stocks, Categorías y Bajas):** `StockController`, `CategoriaStockController`, `StockService`, `Stock`, `CategoriaStock`, `BajaStock`, `StockPolicy`, bajas auditables y reversión.
8. **Proveedores:** `ProveedorController`, `Proveedor`.
9. **Compras, Ventas y Facturación de Inventario:** `MovimientoInventarioController`, `Factura`, `FacturaItem`, `FacturaPolicy`, `Facturable`, impresión A4 y POS.
10. **Cotizaciones:** `CotizacionController`, `Cotizacion`, `CotizacionItem`, `CotizacionPolicy`, estados, conversión a orden/venta, anulación, rechazo, reactivación y PDF.
11. **Mantenimientos (Órdenes de Servicio):** `MantenimientoController`, `AbonoController`, `MantenimientoStockController`, `Mantenimiento`, `MantenimientoPolicy`, `OrdenService`, `OrdenEstadoService`, `CalculaCostoOrden`, `HandlesAbono`, `HandlesStockAttach`, duplicación, factura A4/POS, ticket recepción POS, PDF y reportes.
12. **Electrónicas (Órdenes Electrónicas):** `ElectronicaController`, `ElectronicaAbonoController`, `ElectronicaStockController`, `Electronica`, `ElectronicaPolicy`, mismo ciclo de abonos, repuestos, facturas A4/POS y reportes.
13. **Caja y Conceptos de Caja:** `MovimientoCajaController`, `ConceptoCajaController`, `MovimientoCaja`, `ConceptoCaja`, `MovimientoCajaPolicy`, `EfectivoCaja`, `AnulacionService`, abonos, impresión A4/POS y anulación.
14. **Cierre de Caja:** `CierreCajaController`, `CierreCaja`, `CierreCajaPolicy`, `CierreCajaGuard`, conciliación de efectivo esperado vs contado, bloqueo de fechas cerradas.
15. **Reportes Operativos y Financieros:** `ReporteController`, `ReporteFinancieroController` (diario, acumulado, operaciones), exportaciones Excel (`app/Exports/*` con `SafeValueBinder`/`TextoExcel`) y PDF (`dompdf`).
16. **Usuarios y Roles (RBAC):** `UserController`, `User`, `UserPolicy`, roles `admin`, `tecnico`, `invitado`.
17. **Configuración de Empresa:** `ConfiguracionController`, `Configuracion`.
18. **Auditoría / Eventos:** `EventoController`, `Evento`, trait `Auditable`.
19. **Respaldos y Continuidad:** `BackupController`, `BackupDatabase`, `VerificarRespaldo`, `ManifiestoRespaldos`, `ModoRestauracion`, `BloqueoPorRestauracion`, `scripts/instalar-tarea-programada.{bat,ps1}`.

## 4. Roles Identificados

| Rol | Descripción en `routes/web.php` |
|---|---|
| `admin` | Acceso total, incluyendo configuración de empresa, auditoría/eventos, respaldos, cierre de caja y anulaciones sin contraseña adicional. |
| `tecnico` | Operación diaria (crear y consultar módulos operativos); anulaciones/bajas y ciertas ediciones restringidas con verificación de contraseña administrativa. |
| `invitado` | Acceso estrictamente de solo lectura limitado a `/guest/dashboard`, `/guest/search`, `/consulta/*`, y detalle/factura/recepción de órdenes verificadas. |
