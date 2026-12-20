# 18 — Checklist de Preparación para Producción (Fase 16)

Verificado mediante `php artisan app:preflight`, `php artisan security:check`, `php artisan app:verificar-migraciones` y auditoría directa del código.

## 1. Controles de Código (Verificados en Rama `audit/production-readiness`)

- [x] `composer audit`: **0 vulnerabilidades** (Laravel `13.48.0`, Symfony `8.2.2`, Guzzle `8.8.1`).
- [x] `npm audit --omit=dev`: **0 vulnerabilidades**.
- [x] `vendor/bin/pint --test`: **passed** (0 violaciones).
- [x] `npm run build`: **compilado sin errores** (`public/build/manifest.json` vigente).
- [x] `BackupController::gitUpdate()` deshabilitado por defecto en producción (`ALLOW_WEB_GIT_UPDATE=false`).
- [x] `BackupController::download()/destroy()` restringidos a `['sql', 'zip', 'gz']` y bloquean `manifiesto.json`.
- [x] Protección contra Zip Slip y Zip Bomb en `BackupController::restore()`.
- [x] `DuskServiceProvider` bloqueado fuera de `local`/`testing`.
- [x] Catálogo `/design-system` bloqueado fuera de `local`/`testing`.
- [x] Document root apunta a `public/`, `.htaccess` con `-Indexes` y mitigación CVE-2024-4577 ajustada.
- [x] `public/storage` enlazado y permisos de escritura en `storage/` y `bootstrap/cache/`.

## 2. Requisitos Obligatorios de Entorno en Servidor de Producción (Pendientes de Aplicar en Destino)

> Los siguientes ítems provienen de `app:preflight` y `security:check` sobre el entorno local. **No se modificó `.env` local** por política de seguridad (`AGENTS.md`). Deben configurarse en el servidor de producción real antes de abrir acceso:

- [ ] `APP_ENV=production` y `APP_DEBUG=false`.
- [ ] `APP_KEY` única generada con `php artisan key:generate`.
- [ ] `APP_URL=https://<dominio-real>` con certificado TLS válido y `SESSION_SECURE_COOKIE=true`.
- [ ] `APP_TRUSTED_HOSTS=<dominio-real>` si opera detrás de proxy reverso (Nginx/Apache).
- [ ] Vaciar `ADMIN_DEFAULT_PASSWORD`, `TECNICO_DEFAULT_PASSWORD` e `INVITADO_DEFAULT_PASSWORD` en `.env` tras definir contraseñas reales.
- [ ] Usuario MySQL dedicado (no `root`) con privilegios mínimos sobre la base de datos del proyecto y contraseña fuerte.
- [ ] Configurar `MYSQLDUMP_PATH` (y `MYSQL_PATH` si aplica) apuntando a los binarios reales del servidor.
- [ ] Configurar `BACKUP_PASSWORD` (clave AES-256 guardada físicamente aparte) y `GOOGLE_DRIVE_BACKUP_PATH` (o destino externo).
- [ ] Activar el Programador de Tareas (`cron` o `scripts/instalar-tarea-programada.bat`) ejecutando `php artisan schedule:run` cada minuto.
- [ ] Reemplazar datos de demostración de empresa (NIT demo) con los datos reales del negocio en `/configuracion`.
- [ ] Ejecutar `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` y `php artisan event:cache`.
- [ ] Ejecutar `php artisan app:preflight` y `php artisan security:check` confirmando **0 bloqueantes**.
