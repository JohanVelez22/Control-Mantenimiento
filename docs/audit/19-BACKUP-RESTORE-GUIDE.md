# 19 — Guía de Respaldos, Restauración y Continuidad (Fase 17)

## 1. Alcance del Respaldo
El comando `php artisan app:backup-db` respalda:
1. **Base de datos MySQL** (`mysqldump` con `--single-transaction`, exclusión de tablas de sesiones/caché efímeras).
2. **Archivos multimedia cargados** (`storage/app/public/`).
3. **Huella de integridad SHA-256** registrada automáticamente en `storage/app/backups/manifiesto.json` (`ManifiestoRespaldos`).
4. **Exclusión estricta de secretos:** `.env`, logs y credenciales nunca se incluyen en los paquetes ZIP.

## 2. Política Recomendada (A Confirmar con el Negocio)
- **Frecuencia:** Diario automático vía Laravel Scheduler (`schedule:run`), más respaldo manual previo a cada despliegue o migración.
- **Retención:** `BACKUP_RETENTION_DAYS=15` a `30` días en disco local + copia externa en `GOOGLE_DRIVE_BACKUP_PATH` (o almacenamiento offsite).
- **Cifrado:** Definir `BACKUP_PASSWORD` en `.env` para cifrado ZIP AES-256 (conservar copia física/gestor de contraseñas fuera del servidor).
- **RPO / RTO sugeridos:** RPO <= 24 horas (respaldo diario), RTO <= 60 minutos (restauración verificada). *Ajustar según criticidad operativa acordada con el cliente.*

## 3. Verificación de Integridad (No Confiar Solo en la Existencia del Archivo)
```bash
# Restaura el respaldo en una base temporal y compara tablas/conteos contra la base viva (solo lectura sobre la viva)
php artisan app:verificar-respaldo --archivo=<nombre_archivo.sql|zip>
```
> Nota: En producción, `BackupController::restore()` exige contraseña del administrador, valida la huella SHA-256 en `manifiesto.json`, verifica límites Zip Slip / Zip Bomb, ejecuta `app:verificar-respaldo` en base temporal, crea un respaldo de seguridad del estado actual, activa `ModoRestauracion` y preserva la tabla `eventos`.

## 4. Procedimiento de Restauración Manual (CLI de Emergencia)
1. Activar modo mantenimiento: `php artisan down`.
2. Crear respaldo de seguridad del estado actual: `php artisan app:backup-db --sin-rotacion`.
3. Validar el respaldo objetivo: `php artisan app:verificar-respaldo --archivo=<archivo>`.
4. Restaurar desde el panel (`/configuracion` → Respaldos) o vía cliente `mysql` sobre la base objetivo.
5. Verificar integridad: `php artisan system:audit` y `php artisan app:verificar-migraciones`.
6. Reactivar servicio: `php artisan up`.
