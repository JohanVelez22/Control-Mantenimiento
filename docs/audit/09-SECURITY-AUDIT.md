# 09 — Auditoría de Seguridad Informática (OWASP Top 10 / ASVS — Fase 7)

- **Fecha:** 2026-12-19
- **Dependencias PHP (`composer audit`):** **0 vulnerabilidades** (antes: 72 avisos en 12 paquetes; resueltos tras actualización compatible a Laravel `13.48.0`, Symfony `8.2.2`, Guzzle `8.8.1`, Carbon `3.16.0`, CommonMark `2.10.15`, phpdotenv `5.8.1`).
- **Dependencias NPM (`npm audit --omit=dev`):** **0 vulnerabilidades**.

## 1. Controles OWASP Verificados

| Categoría OWASP | Estado | Evidencia |
|---|---|---|
| **A01 Broken Access Control / IDOR** | **Corregido y comprobado** | `CheckRole` + 9 Policies + 8 Gates. Corregido bypass de `manifiesto.json` en `BackupController`, colisión de email genérico `invitado@tecnisystemas.com` y acceso a anuladas en `MantenimientoPolicy`/`ElectronicaPolicy`, y protección `can:manage-caja` en `conceptos`. |
| **A02 Cryptographic Failures** | **Comprobado** | Bcrypt (`BCRYPT_ROUNDS=12`), `SESSION_ENCRYPT=true`, cookies `httpOnly`/`sameSite=lax`, cifrado opcional AES-256 en respaldos ZIP (`BACKUP_PASSWORD`). |
| **A03 Injection (SQLi, XSS, CSV/Excel)** | **Corregido y comprobado** | 0 SQLi (todas las consultas parametrizadas). 0 XSS en Blade (`{!! !!}` solo con `nl2br(e(...))`). Eliminado **DOM XSS** en `configuracion/index.blade.php` (`renderBackupFiles` y modales). `SafeValueBinder` activo globalmente en `config/excel.php`. |
| **A04 Insecure Design** | **Corregido y comprobado** | `gitUpdate()` deshabilitado por defecto en producción (`ALLOW_WEB_GIT_UPDATE=false`). Protección contra Zip Bomb (máx. 5.000 archivos / 2 GB descomprimidos) y Zip Slip en `BackupController::restore()`. |
| **A05 Security Misconfiguration** | **Parcialmente comprobado (entorno local)** | Dompdf hardened (`enable_php=false`, `enable_javascript=false`, `enable_remote=false`). Regla `.htaccess` CVE-2024-4577 ajustada para evitar falsos positivos 403. Pendiente aplicar `.env` de producción en servidor destino (`APP_ENV=production`, `HTTPS`, `APP_TRUSTED_HOSTS`, vaciar `*_DEFAULT_PASSWORD`). |
| **A06 Vulnerable Components** | **Corregido y comprobado** | `composer audit`: **0 advisories** (incluye parche de `CVE-2026-149603` en `symfony/http-foundation`). `npm audit --omit=dev`: **0 vulnerabilities**. |
| **A07 Auth & Session Management** | **Corregido y comprobado** | Lockout progresivo, `DUMMY_HASH`, cambio obligatorio de contraseña, rotación de `remember_token`, rechazo de `PasswordsConocidas` añadido a `UserController::store()/update()`, cierre de sesiones en `anular()` con chequeo de driver. |
| **A08 Software & Data Integrity** | **Corregido y comprobado** | `manifiesto.json` SHA-256 protegido contra descarga/eliminación web (`BackupController`). SRI `sha384` verificado en assets locales. |
| **A09 Logging & Monitoring** | **Comprobado** | Trait `Auditable` enmascara PII (`password`, `email`, `identificacion`, `telefono`, `movil`, `direccion`). |

## 2. Hallazgos de Seguridad y Estado

| ID | Sev | Descripción | Estado |
|---|---|---|---|
| `P0-SEC-01` | **P0** | 72 avisos en `composer audit` (incl. `CVE-2026-149603` multipart upload y 28 avisos en Laravel 13.40.0). | **Corregido y comprobado (0 avisos)** |
| `P1-SEC-01` | **P1** | `BackupController::download()/destroy()` permitían descargar/borrar `manifiesto.json` y anular verificación SHA-256. | **Corregido y comprobado** |
| `P1-SEC-02` | **P1** | Enlace por correo genérico `invitado@tecnisystemas.com` y acceso de `invitado` a órdenes anuladas en Policies. | **Corregido y comprobado** |
| `P1-SEC-03` | **P1** | `BackupController::gitUpdate()` permitía `git pull`/`composer`/`npm` desde web en producción. | **Corregido y comprobado** |
| `P1-UI-5` | **P1** | DOM XSS por interpolación sin escape de `filename` en `innerHTML` y `onclick` en `configuracion/index.blade.php`. | **Corregido y comprobado** |
| `P1-SEC-04` | **P1** | CSP `script-src` conserva `'unsafe-inline'` debido a scripts inline en vistas Blade. | **Pendiente (deuda conocida, ver `23-RISK-MATRIX.md`)** |
| `P2-SEC-02` | **P2** | `UserController` no rechazaba `PasswordsConocidas::es()`. | **Corregido y comprobado** |
| `P2-SEC-05` | **P2** | `BackupController::restore()` sin límites de Zip Bomb. | **Corregido y comprobado** |
| `P2-SEC-06` | **P2** | Validación de fotos de usuario sin `image|dimensions:max_width=4096,max_height=4096`. | **Corregido y comprobado** |
| `P3-SEC-05` | **P3** | `.htaccess` bloqueaba búsquedas legítimas con `-d`/`-s`/`-u`/`-w` en query string. | **Corregido y comprobado** |
