# 20 — Guía de Despliegue a Producción (Fase 16)

> Adaptada al stack verificado: **PHP 8.4**, **Laravel 13.48**, **MySQL 8.x (InnoDB)**, **Node 20+/Vite 8**, **Nginx/Apache** con `DocumentRoot` en `public/`.

## 1. Pre-Despliegue (Ventana de Mantenimiento)
```bash
# 1. Respaldo previo obligatorio
php artisan app:backup-db

# 2. Verificación de solo lectura de migraciones y duplicados
php artisan app:verificar-migraciones
```

## 2. Despliegue de Código y Dependencias
```bash
# 3. Activar modo mantenimiento
php artisan down --retry=60

# 4. Actualizar código desde la rama/tag aprobado
git fetch origin
git checkout <tag-o-commit-aprobado>

# 5. Instalar dependencias de producción (sin dev)
composer install --no-dev --optimize-autoloader --no-interaction

# 6. Compilar activos frontend
npm ci
npm run build

# 7. Enlace simbólico de almacenamiento
php artisan storage:link

# 8. Ejecutar migraciones pendientes
php artisan migrate --force

# 9. Optimizar cachés de Laravel
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

## 3. Verificación Post-Despliegue (Smoke Test)
```bash
# 10. Validar preflight, seguridad y auditoría interna
php artisan app:preflight
php artisan security:check
php artisan system:audit

# 11. Confirmar que rutas Dusk no existen en producción
php artisan route:list --path=_dusk

# 12. Levantar la aplicación
php artisan up
```

## 4. Verificaciones Web Manuales Post-Salida
- Acceder a `https://<dominio>/login` y confirmar carga de estilos/JS sin errores de consola.
- Confirmar que `https://<dominio>/.env` devuelve `403` o `404`.
- Confirmar que `https://<dominio>/design-system` devuelve `404`.
- Confirmar ejecución periódica del scheduler (`php artisan schedule:list`).
