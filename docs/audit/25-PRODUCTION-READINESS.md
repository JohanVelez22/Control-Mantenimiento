# 25 — Certificación de Preparación para Producción

- **Proyecto:** WolfCore System (`johanvelez22/control-mantenimiento`)
- **Rama auditada:** `audit/production-readiness`
- **Fecha:** 2026-12-19

## Dictamen Oficial

### **LISTO CON CONDICIONES**

El código fuente de **WolfCore System** **no presenta hallazgos críticos (`P0`) ni bloqueantes de código abiertos**: todos los defectos críticos y altos detectados en dependencias (`72 → 0` avisos en `composer audit`), integridad financiera (`ProveedorController`, `MovimientoCajaController`, `ReporteController`, `CotizacionController`, `EfectivoCaja`, `MovimientoInventarioController`), seguridad (`BackupController`, `MantenimientoPolicy`, `ElectronicaPolicy`, `GuestController`, `UserController`, DOM XSS en `configuracion/index.blade.php`) y accesibilidad/PDF fueron corregidos, revisados independientemente en Fase 18 y verificados con pruebas automatizadas.

Se clasifica como **LISTO CON CONDICIONES** (y no *LISTO PARA PRODUCCIÓN* incondicional) porque existen **condiciones operativas de infraestructura/entorno** que deben ejecutarse en el servidor destino antes de habilitar usuarios reales:

## Condiciones Obligatorias Antes de Salir a Producción

1. **Configuración `.env` de Producción (`app:preflight`):**
   - Establecer `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<dominio-real>`, `SESSION_SECURE_COOKIE=true`, `APP_TRUSTED_HOSTS=<dominio-real>`.
   - Vaciar `ADMIN_DEFAULT_PASSWORD`, `TECNICO_DEFAULT_PASSWORD` e `INVITADO_DEFAULT_PASSWORD`.
   - Configurar `MYSQLDUMP_PATH`, `BACKUP_PASSWORD` (AES-256) y `GOOGLE_DRIVE_BACKUP_PATH` (o copia externa).
2. **Programador de Tareas y Respaldo Inicial:**
   - Activar `php artisan schedule:run` cada minuto (cron o `scripts/instalar-tarea-programada.bat`).
   - Ejecutar `php artisan app:backup-db` y verificarlo con `php artisan app:verificar-respaldo`.
3. **Datos Reales de Empresa:**
   - Sustituir el NIT y datos de demostración en `/configuracion` por los datos reales del negocio (o ejecutar `php artisan app:clean-data --produccion` si el despliegue inicia desde cero).
4. **Verificación Final en Servidor Destino:**
   - Ejecutar `php artisan app:preflight`, `php artisan security:check` y `php artisan system:audit` confirmando **0 bloqueantes**.
5. **Aceptación de Riesgos Residuales Documentados:**
   - Revisar y aceptar los riesgos medios/bajos documentados en [23-RISK-MATRIX.md](23-RISK-MATRIX.md) (CSP `'unsafe-inline'`, verificación visual en navegadores reales y confirmación de regla RBAC para edición de precios por `tecnico`).
