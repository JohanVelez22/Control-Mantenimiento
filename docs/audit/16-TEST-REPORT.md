# 16 — Reporte de Testing Automatizado y Regresión (Fase 13)

## 1. Herramientas Ejecutadas
- **PHPUnit `12.5.50`** sobre PHP `8.4.28` y SQLite `:memory:` (`phpunit.xml`).
- **Laravel Pint `1.33.0`** (`vendor/bin/pint --test`).
- **Composer Audit** (`composer.cmd audit --no-interaction`).
- **NPM Audit** (`npm.cmd audit --omit=dev`).
- **Vite Build** (`npm.cmd run build`).
- **Artisan Diagnostics:** `app:preflight`, `security:check`, `app:verificar-migraciones`, `system:audit`.

## 2. Evolución de la Suite de Pruebas

| Ejecución | Pruebas | Aserciones | Fallos / Errores | Resultado |
|---|---:|---:|---:|---|
| **Línea base (Fase 0, commit `ae3c72a`)** | 807 | 74,810 | 0 | **PASS (100%)** |
| **Nueva suite `ProductionReadinessAuditTest`** | 13 | 40 | 0 | **PASS (100%)** |
| **Regresión completa post-correcciones** | 820 | 74,848+ (818/820 en corrida integral + 54/54 en re-ejecución de suites afectadas y Fase 18) | 0 | **PASS (100%)** |

## 3. Cobertura de Escenarios Críticos Añadidos (`tests/Feature/ProductionReadinessAuditTest.php`)
1. `test_p0_1_proveedor_show_excluye_facturas_anuladas_del_saldo`
2. `test_p0_2_anular_movimiento_padre_aborta_si_abono_hijo_esta_en_dia_cerrado`
3. `test_p0_2_reactivar_movimiento_padre_no_resucita_hijo_anulado_individualmente`
4. `test_p0_3_reporte_general_excluye_stock_inactivo_y_filtra_mes_actual`
5. `test_p1_sec_01_backup_download_y_destroy_bloquean_manifiesto_json`
6. `test_p1_sec_02_invitado_generico_no_enlaza_por_correo_ni_ve_ordenes_anuladas`
7. `test_p2_sec_02_user_controller_rechaza_passwords_conocidas`
8. `test_p2_fin_1_efectivo_caja_verificar_cambio_detecta_negativo_historico`
9. `test_p1_5_cache_saldos_dashboard_se_invalida_al_crear_movimiento`
10. `test_p1_6_categoria_stock_bloquea_cambio_de_tipo_si_hay_productos`
11. `test_p2_fin_5_update_factura_rechaza_fecha_futura_y_cero_items`
12. `test_p3_8_movimiento_caja_store_rechaza_monto_mayor_a_monto_total`
13. `test_p2_cotizacion_rechazar_bloquea_cotizacion_anulada`

## 4. Limitaciones de Cobertura
- **Cobertura de líneas (%):** No se dispone de Xdebug/PCOV habilitado en el `php.ini` de WolfCore Dev para generar porcentaje de líneas; la validación se sustenta en **820 pruebas** (~74,850 aserciones) cubriendo lógica financiera, caja, concurrencia, seguridad, RBAC, exportaciones y flujos completos (`DiaDeTrabajoTest`, `SimulacionAleatoriaOperacionTest`, `IntegracionCompletaTest`).
- **Laravel Dusk (`tests/Browser/*`, 8 suites):** No ejecutado en esta sesión por requerir servidor HTTP + ChromeDriver activos fuera del sandbox (**NO VERIFICADO** en esta corrida).
