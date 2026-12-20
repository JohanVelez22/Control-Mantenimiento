# 02 — Reporte de Línea Base (Fase 0)

- **Fecha:** 2026-12-19
- **Commit base:** `ae3c72a` (`main`)
- **Rama de auditoría:** `audit/production-readiness`

## 1. Resumen de Verificaciones de Línea Base

| Verificación | Comando | Resultado | Evidencia |
|---|---|---|---|
| **Suite PHPUnit (Unit/Feature/Integration)** | `php.cmd vendor/phpunit/phpunit/phpunit` | **PASS** — `807 tests, 74,810 assertions` (0 fallos, 3m30s, 150 MB) | [baseline-phpunit.txt](evidence/baseline-phpunit.txt) |
| **Estilo de código (Laravel Pint)** | `php.cmd vendor/bin/pint --test` | **PASS** — `{"tool":"pint","result":"passed"}` (0 violaciones) | Ejecución directa |
| **Compilación de activos (Vite)** | `npm.cmd run build` | **PASS** — `6.29s` (`app.css` 13.66 kB gz, `glass.css` 34.21 kB gz, `app.js` 1.51 kB gz) | Ejecución directa |
| **Auditoría NPM (producción)** | `npm.cmd audit --omit=dev` | **PASS** — `0 vulnerabilities` | Ejecución directa |
| **Auditoría Composer** | `composer.cmd audit --no-interaction` | **FAIL (P1)** — `72 security vulnerability advisories affecting 12 packages` | Análisis en Fase 7 (`09-SECURITY-AUDIT.md`) |
| **Integridad de Migraciones** | `php.cmd artisan app:verificar-migraciones` | **PASS** — 0 migraciones pendientes, 0 duplicados en 7 tablas críticas | Ejecución directa |
| **Auditoría Interna (`system:audit`)** | `php.cmd artisan system:audit` | **PASS** — `14/14` verificaciones aprobadas (BD, inventario, facturas, caja, RBAC) | Ejecución directa |
| **Seguridad de Entorno (`security:check`)** | `php.cmd artisan security:check` | **FAIL (Entorno local)** — 2 advertencias: `APP_ENV != production` y contraseñas por defecto presentes en `.env` local | Ejecución directa |
| **Preflight de Despliegue (`app:preflight`)** | `php.cmd artisan app:preflight` | **FAIL (Entorno local)** — 4 bloqueantes (`APP_ENV`, `MYSQLDUMP_PATH`, Scheduler inactivo, contraseñas por defecto en `.env`) y 5 avisos (`HTTPS`, respaldo reciente, copia externa, `BACKUP_PASSWORD`, NIT demo) | Ejecución directa |

## 2. Observaciones Críticas de la Línea Base

1. **Punto de recuperación establecido:** La rama `main` permanece intacta en `ae3c72a`. Todo trabajo de auditoría y corrección se ejecuta sobre `audit/production-readiness`. Los archivos no versionados `AGENTS.md` y `CLAUDE.md` (administrados por WolfCore Dev) no se modifican ni se versionan.
2. **Base de datos de pruebas aislada:** `phpunit.xml` ejecuta todas las pruebas contra SQLite `:memory:` con `APP_ENV=testing`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` y `SESSION_DRIVER=array`, sin tocar MySQL local ni enviar correos/peticiones reales.
3. **Incidencia en `php artisan test` con WolfCore Dev:** Al invocar `php.cmd artisan test`, Laravel lanza un subproceso con `PHP_BINARY` (`php.exe`) sin propagar el flag `-c <php.ini>` de WolfCore Dev, causando error de extensión `mbstring` ausente. Ejecutar `php.cmd vendor/phpunit/phpunit/phpunit` directamente sí carga `C:\Users\Zen-Pas\AppData\Local\WolfCoreDev\etc\php\8.4\php.ini` y ejecuta las 807 pruebas sin errores.
4. **Dependencias PHP con avisos de seguridad:** `composer audit` detectó 72 avisos en 12 paquetes (a diciembre 2026, tras la última actualización de noviembre 2026). Este hallazgo se clasifica preliminarmente como **P1** hasta completar el análisis de severidad, explotabilidad real y compatibilidad de actualización en Fase 7.
5. **Bloqueantes de `app:preflight`:** Los 4 bloqueantes y 5 avisos corresponden a configuración del entorno local de desarrollo (`.env` y Programador de Tareas de Windows), no a defectos del código fuente. No se modifica `.env` por política de seguridad (`AGENTS.md`); quedan registrados como requisitos previos obligatorios para producción.

## 3. Conclusión de Fase 0

La Fase 0 queda **COMPLETADA Y VERIFICADA** con línea base reproducible (`807/807` pruebas en verde). Se continúa con la consolidación de los hallazgos de Fases 1 a 12 provenientes de la auditoría profunda del código fuente.
