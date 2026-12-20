# 00 — Plan de Auditoría Integral y Certificación de Producción

- **Proyecto:** WolfCore System (`johanvelez22/control-mantenimiento` — Tecni-Systemas / Wolf Guard)
- **Fecha de inicio:** 2026-12-19
- **Rama de trabajo:** `audit/production-readiness` (creada desde `main` en commit `ae3c72a`)
- **Alcance:** Auditoría completa (Fases 0 a 18), corrección verificada de hallazgos reales, validación automatizada y certificación objetiva de preparación para producción.

## 1. Metodología y Principios de Ejecución

1. **Evidencia sobre suposiciones:** Ningún módulo o control se marca como aprobado sin inspección directa de código, ejecución de pruebas o verificación real. Los documentos históricos (`docs/auditoria-integral/`, `SECURITY_DEBT.md`) se consultan solo como referencia contextual; todas las conclusiones se revalidan independientemente.
2. **Seguridad y preservación de datos:** No se ejecutan comandos destructivos sobre MySQL local, no se modifican datos reales, no se exponen secretos de `.env` y todas las pruebas automatizadas corren contra SQLite en memoria (`phpunit.xml`).
3. **Gestión de cambios controlada:** Toda corrección se vincula a un hallazgo clasificado (`P0` a `P4`), acompañada de pruebas automatizadas y commits atómicos en `audit/production-readiness`.
4. **Revisión independiente (Fase 18):** Al finalizar las correcciones, un subagente independiente audita el diff completo y revalida la suite completa para descartar regresiones.

## 2. Fases de Ejecución y Entregables

| Fase | Objetivo | Entregables principales |
|---|---|---|
| **Fase 0** | Inventario, respaldo Git y diagnóstico de línea base | `00-AUDIT-PLAN.md`, `01-PROJECT-INVENTORY.md`, `02-BASELINE-REPORT.md`, `AUDIT-STATE.md` |
| **Fases 1–4** | Arquitectura, calidad de código, matriz funcional, BD y rendimiento SQL | `03-ARCHITECTURE-REPORT.md`, `04-FUNCTIONAL-MATRIX.md`, `05-DATABASE-AUDIT.md`, `06-QUERY-PERFORMANCE.md` |
| **Fases 5–6** | Precisión matemática, lógica financiera, contable y módulo de Caja/Cierre | `07-FINANCIAL-AUDIT.md`, `08-CASH-AUDIT.md` |
| **Fases 7–8** | Seguridad OWASP Top 10/ASVS, dependencias, autenticación, roles y permisos | `09-SECURITY-AUDIT.md`, `10-ROLES-PERMISSIONS-MATRIX.md` |
| **Fases 9–11** | Auditoría UI/UX Apple Liquid Glass, Design System, Responsive, WCAG 2.2 AA y Reportes/Impresión | `11-UI-UX-AUDIT.md`, `12-DESIGN-SYSTEM.md`, `13-RESPONSIVE-ACCESSIBILITY.md`, `14-REPORTS-VALIDATION.md` |
| **Fases 12–15** | Rendimiento, testing automatizado, concurrencia, estabilidad y trazabilidad | `15-PERFORMANCE-REPORT.md`, `16-TEST-REPORT.md`, `17-CONCURRENCY-REPORT.md` |
| **Fases 16–18** | Preparación para producción, backups/restore, despliegue, rollback y auditoría final independiente | `18-PRODUCTION-CHECKLIST.md`, `19-BACKUP-RESTORE-GUIDE.md`, `20-DEPLOYMENT-GUIDE.md`, `21-ROLLBACK-GUIDE.md`, `22-CHANGELOG.md`, `23-RISK-MATRIX.md`, `24-FINAL-AUDIT-REPORT.md`, `25-PRODUCTION-READINESS.md` |

## 3. Escala de Severidad

- **P0 (Crítico / Bloqueante):** Pérdida/corrupción de datos, error financiero/contable grave, vulnerabilidad crítica explotable, caída del sistema o bypass de autorización. Impide producción.
- **P1 (Alto):** Falla funcional importante, riesgo alto de seguridad o concurrencia, vulnerabilidad alta aplicable en dependencias o inconsistencia de reportes. Impide producción sin resolución o mitigación verificada.
- **P2 (Medio):** Defecto moderado, deuda de seguridad/mantenibilidad media, degradación de rendimiento o inconsistencia visual/accesibilidad.
- **P3 (Bajo):** Detalle menor de UX, código no óptimo o mejora de robustez.
- **P4 (Opcional):** Mejora evolutiva recomendada para iteraciones futuras.

## 4. Criterios de Decisión Final

- **LISTO PARA PRODUCCIÓN:** 0 P0 abiertos, 0 P1 abiertos, pruebas críticas en verde, controles financieros/caja/seguridad/permisos verificados y checklist de producción completo.
- **LISTO CON CONDICIONES:** 0 P0/P1 de código abiertos, pero existen condiciones operativas/infraestructura (p. ej. `.env` de producción, HTTPS, Scheduler, respaldo inicial) documentadas y pendientes de ejecución en el servidor destino.
- **NO LISTO PARA PRODUCCIÓN:** Existe al menos un P0 o P1 abierto sin resolver, pruebas críticas fallidas o controles obligatorios sin verificar.
