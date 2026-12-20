# 21 — Guía de Rollback de Despliegue (Fase 17)

## 1. Cuándo Ejecutar Rollback
- Error 500 recurrente en flujos críticos tras el despliegue.
- Inconsistencia en saldos de caja, facturas o inventario detectada por `php artisan system:audit`.
- Fallo de migración que impide el arranque normal.

## 2. Procedimiento de Rollback Seguro
```bash
# 1. Poner la aplicación en mantenimiento
php artisan down

# 2. Si hubo cambios de esquema o datos comprometidos, restaurar el respaldo previo al despliegue
# (NO ejecutar migrate:rollback a ciegas si hubo migraciones destructivas o cambios de precisión)
php artisan app:verificar-respaldo --archivo=<respaldo_previo>
# Restaurar el archivo verificado en MySQL

# 3. Volver al commit o tag estable anterior
git checkout <tag-o-commit-anterior>

# 4. Reinstalar dependencias exactas del lockfile anterior y recompilar assets
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

# 5. Limpiar y reconstruir cachés
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Verificar estado y reactivar
php artisan system:audit
php artisan up
```

## 3. Limitaciones de Reversión Documentadas
- Las migraciones históricas anteriores a `2026_07_07` que renombran columnas no son reversibles en SQLite y pueden implicar pérdida de datos si se revierten sobre MySQL. **Ante cualquier fallo de migración en producción, la estrategia autorizada es restaurar el respaldo previo (`app:backup-db`)** en lugar de `migrate:rollback`.
- Los archivos nuevos subidos a `storage/app/public/` después del respaldo no se eliminan automáticamente al restaurar solo `.sql` (usar respaldo `.zip` integral si se requiere sincronizar multimedia).
