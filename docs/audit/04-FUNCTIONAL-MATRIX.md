# 04 — Matriz de Trazabilidad Funcional (Fase 2)

Inspección directa de los 19 módulos funcionales de **WolfCore System**:

| Módulo | Rutas / Controlador | CRUD / Estados | Validación y Persistencia | Hallazgos y Estado |
|---|---|---|---|---|
| **Autenticación y Contraseñas** | `AuthController`, `PasswordController` | Login, Logout, cambio obligatorio | Lockout progresivo IP/cuenta, `DUMMY_HASH`, `PasswordsConocidas` | **Correcto y comprobado** |
| **Dashboard** | `DashboardController` | Consulta KPIs y gráficas | Caché `dashboard_saldos_caja_*` ahora invalidada por `MovimientoCaja` (`P1-5`) | **Corregido y comprobado** |
| **Portal Invitado / Consulta** | `GuestController`, `MantenimientoPolicy`, `ElectronicaPolicy` | Consulta por cédula + código aleatorio | Bloqueado enlace por correo genérico `invitado@tecnisystemas.com` y acceso a anuladas (`P1-SEC-02`); `withSum('abonos')` + límite 100 | **Corregido y comprobado** |
| **Clientes** | `ClienteController` | Crear, listar, editar, anular/reactivar | Validación Colombia (`ColombiaHelper`), bloqueo por órdenes pendientes | **Correcto y comprobado** |
| **Equipos** | `EquipoController` | Crear, editar, anular, dar de baja, reactivar | Validación propietario cliente/proveedor | **Correcto y comprobado** (P2: filtrar activos en select) |
| **Técnicos** | `TecnicoController` | Crear, editar, anular/reactivar | Precios diferenciados por tipo cliente | **Correcto y comprobado** |
| **Stocks / Categorías / Bajas** | `StockController`, `CategoriaStockController`, `StockService` | Crear, editar, baja auditable, revertir, anular | Bloqueo de cambio de `tipo` en categoría usada (`P1-6`); stock nunca negativo | **Corregido y comprobado** |
| **Proveedores** | `ProveedorController` | Crear, ver saldo, editar, anular/reactivar | `show()` ahora excluye facturas anuladas del saldo por pagar (`P0-1`) | **Corregido y comprobado** |
| **Compras / Ventas / Facturas** | `MovimientoInventarioController` | Compra, venta, listar, ver, editar, anular, imprimir A4/POS | `updateFactura()` ahora exige `before_or_equal:today`, `decimal:0,2`, `max` y >=1 ítem (`P1-2`); `anularFactura()` reconsulta movimientos tras `lockForUpdate` | **Corregido y comprobado** |
| **Cotizaciones** | `CotizacionController` | Crear, editar, rechazar, anular, reactivar, convertir a factura, PDF | `update()` con `lockForUpdate()`; `convertir()` valida `CierreCajaGuard` dentro de transacción (`P0-4`, `P1-FIN-2`); `rechazar()` bloquea anuladas; `Monto::parse()` en servidor | **Corregido y comprobado** |
| **Mantenimientos** | `MantenimientoController`, `AbonoController`, `MantenimientoStockController` | Crear, ver, editar, duplicar, abonos, repuestos, anular, factura A4/POS, recepción, PDF | `HandlesStockAttach` revalida `anulado` tras lock (`P1-1`); `show()` no carga catálogo `Stock` para `invitado` (`P3-SEC-01`) | **Corregido y comprobado** |
| **Electrónicas** | `ElectronicaController`, `ElectronicaAbonoController`, `ElectronicaStockController` | Igual que Mantenimientos (sin `duplicate`) | Mismas protecciones en `HandlesStockAttach` y `show()` | **Corregido y comprobado** |
| **Caja y Conceptos** | `MovimientoCajaController`, `ConceptoCajaController` | Crear, ver, editar, duplicar, abonos, anular/reactivar, imprimir A4/POS | Verificación de efectivo in-transacción (`P1-FIN-1`); aborto atómico en hijos cerrados + `anulado_en_cascada` (`P0-2`); `monto <= monto_total` (`P3-8`); ruta `conceptos` bajo `can:manage-caja` | **Corregido y comprobado** |
| **Cierre de Caja** | `CierreCajaController`, `CierreCajaGuard` | Crear, ver, editar, eliminar (reapertura controlada) | Fórmulas de efectivo físico vs consignación verificadas | **Correcto y comprobado** |
| **Reportes Generales** | `ReporteController` | Consulta mensual, Excel, PDF | Filtro mensual unificado en tabla/export y `Stock::activos()` en inventario valorizado (`P0-3`, `P2-FIN-2`) | **Corregido y comprobado** |
| **Reportes Financieros** | `ReporteFinancieroController` | Diario, acumulado, operaciones, Excel, PDF | Filtro `estado='activo'` añadido en `solo_ingresos/egresos`; totales PDF corregidos para `solo_compras/ventas` (`P2-FIN-3`) | **Corregido y comprobado** |
| **Usuarios y RBAC** | `UserController` | CRUD, anular/reactivar, cierre de sesiones | Rechaza `PasswordsConocidas` (`P2-SEC-02`), valida `image|dimensions` (`P2-SEC-06`), chequeo `session.driver` en `anular()` | **Corregido y comprobado** |
| **Configuración de Empresa** | `ConfiguracionController` | Actualizar datos, logo, formato factura | Eliminado DOM XSS en tabla/modales de respaldos (`P1-UI-5`) | **Corregido y comprobado** |
| **Auditoría y Respaldos** | `EventoController`, `BackupController`, `BackupDatabase` | Historial auditable, backup manual/programado, descarga, restauración, gitUpdate | Extensiones estrictas + bloqueo `manifiesto.json` (`P1-SEC-01`), protección Zip Bomb (`P2-SEC-05`), `gitUpdate` bloqueado en producción por defecto (`P1-SEC-03`) | **Corregido y comprobado** |
