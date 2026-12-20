# 10 — Matriz de Roles y Permisos (RBAC — Fase 8)

Roles del sistema: **`admin`**, **`tecnico`**, **`invitado`**.
Mecanismos: Middleware `role` (`CheckRole`), 8 Gates en `AppServiceProvider`, 9 Policies (`app/Policies/*`), y verificación de clave administrativa en `AnulacionService::autorizarOperacionSensible()`.

| Módulo / Acción | `admin` | `tecnico` | `invitado` | Control en Backend |
|---|---|---|---|---|
| **Login / Logout / Cambio Password** | Sí | Sí | Sí | `auth`, `password.cambio`, `throttle:10,1` |
| **Dashboard Principal** | Sí | Sí | Redirige a `/guest/dashboard` | `DashboardController:25` |
| **Portal Invitado (`/guest/*`, `/consulta/*`)** | No | No | Sí (por código + cédula o email propio no genérico) | `role:invitado`, `throttle:30,1`, `GuestController` |
| **Mantenimientos / Electrónicas (Listar / Crear)** | Sí | Sí | No | `role:admin,tecnico`, `MantenimientoPolicy`/`ElectronicaPolicy` |
| **Mantenimientos / Electrónicas (Ver / Factura / Recepción)** | Sí | Sí | Solo propias no anuladas | `Gate::authorize('view')` (`P1-SEC-02` corregido) |
| **Mantenimientos / Electrónicas (Editar / Anular)** | Sí | Requiere clave admin | No | `AnulacionService::autorizarOperacionSensible` |
| **Abonos y Repuestos (Agregar)** | Sí | Sí | No | `role:admin,tecnico` |
| **Abonos y Repuestos (Eliminar / Desvincular)** | Sí | Requiere clave admin | No | `HandlesAbono`, `HandlesStockAttach` |
| **Clientes / Equipos / Técnicos / Proveedores** | Full | Crear/Editar; Anular/Baja requiere clave admin | No | `role:admin,tecnico`, `ClientePolicy` |
| **Stocks / Categorías / Bajas** | Full | Crear/Editar (cambio cantidad, baja, revertir, anular → clave admin) | No | `StockPolicy`, `AnulacionService` |
| **Cotizaciones** | Full | Crear/Editar/Rechazar/Convertir; Anular/Reactivar → clave admin | No | `CotizacionPolicy`, `throttle:10,1` |
| **Inventario (Compras / Ventas / Facturas)** | Full | Crear/Ver/Imprimir; Editar/Anular → clave admin | No | `FacturaPolicy`, `AnulacionService` |
| **Caja y Conceptos de Caja** | Full | Crear/Ver/Imprimir/Abonos; Editar/Anular → clave admin | No | `can:manage-caja`, `MovimientoCajaPolicy` |
| **Cierre de Caja** | Full | Ver; Crear/Editar/Eliminar → clave admin | No | `can:close-caja`, `CierreCajaPolicy` |
| **Reportes y Reportes Financieros** | Sí | Sí | No | `role:admin,tecnico` |
| **Usuarios (`/usuarios`)** | Full (excepto auto-anulación) | Solo perfil propio (sin escalar rol) | No | `UserPolicy`, `can:promote-admin`, `can:manage-users` |
| **Configuración de Empresa (`/configuracion`)** | Sí | No | No | `can:manage-config` |
| **Auditoría / Eventos (`/eventos`)** | Sí | No | No | `can:view-audit` |
| **Respaldos (`/backups/*`)** | Sí (con re-autenticación por clave) | No | No | `can:manage-backups`, `ensureAdmin()`, `confirmarClave()` |

## Observación de Gobierno RBAC (P2-SEC-01 / P2-SEC-03)
- Confirmar con el negocio si los cambios de precios en `Stock` o `Cliente.tipo_cliente` por parte de `tecnico` deben exigir clave administrativa, y considerar registrar en `Evento` el ID del administrador cuya clave autorizó cada operación delegada por un técnico.
