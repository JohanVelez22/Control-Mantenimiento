<?php

/*
|--------------------------------------------------------------------------
| Respaldos de base de datos
|--------------------------------------------------------------------------
| Se leen aquí (y no con env() en el código) para que sigan funcionando con
| `php artisan config:cache`, que deja env() devolviendo solo el valor por defecto.
*/
return [
    // Días que se conservan los respaldos antes de rotarlos.
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 15),

    // Carpeta sincronizada (p. ej. Google Drive) donde se copia cada respaldo. Vacío = no copiar.
    'drive_path' => env('GOOGLE_DRIVE_BACKUP_PATH'),

    // S-08: clave para cifrar los respaldos (ZIP AES-256). Vacío = sin cifrar.
    // Sin esta clave un respaldo cifrado NO se puede restaurar: guárdela por escrito aparte.
    'password' => env('BACKUP_PASSWORD'),

    // Binarios de MySQL. Vacío = búsqueda automática en rutas conocidas de ServBay / Linux.
    'mysqldump_path' => env('MYSQLDUMP_PATH'),
    'mysql_path' => env('MYSQL_PATH'),

    // Deshabilitado por defecto en producción para evitar git pull / composer / npm desde el servidor web.
    'allow_web_git_update' => (bool) env('ALLOW_WEB_GIT_UPDATE', false),
];
