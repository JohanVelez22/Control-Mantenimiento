# 13 — Auditoría Responsive y Accesibilidad WCAG 2.2 AA (Fase 10)

## 1. Correcciones WCAG 2.2 AA Aplicadas

| Criterio WCAG | Hallazgo | Corrección Aplicada | Estado |
|---|---|---|---|
| **2.4.7 Focus Visible** | `_forms.css` eliminaba `outline` en `:focus` para checkboxes, radios y `.ts-password-toggle:focus-visible`. | Reemplazado por `:focus:not(:focus-visible)` y restaurado anillo `2px solid #2563EB` en `:focus-visible`. | **Corregido y comprobado** |
| **2.1.1 Keyboard** | `resources/js/app.js:54` asignaba `btn.tabIndex = -1` al botón de mostrar/ocultar contraseña y omitía `aria-pressed`. | Eliminado `tabIndex = -1`; agregado `aria-pressed="false"|"true"` sincronizado. | **Corregido y comprobado** |
| **2.1.2 / 2.4.3 Focus Trap en Modales** | `Tab` escapaba fuera de los modales hacia el fondo; `closeNotifModal()` no restauraba el foco. | Implementado focus trap global para `[role="dialog"]:not(.hidden)` y llamada a `restoreFocus()` en `closeNotifModal()` (`layouts/app.blade.php`). | **Corregido y comprobado** |
| **2.4.1 Bypass Blocks** | Faltaba enlace "Saltar al contenido principal". | Agregado `<a href="#ts-main" class="sr-only focus:not-sr-only ...">Saltar al contenido principal</a>` en `layouts/app.blade.php`. | **Corregido y comprobado** |
| **2.3.3 Animation from Interactions** | 0 reglas `@media (prefers-reduced-motion: reduce)` en CSS. | Añadida regla global en `resources/css/glass/_animations.css`. | **Corregido y comprobado** |
| **1.4.3 Contrast (Minimum)** | Placeholders `#94A3B8` sobre blanco (~2.56:1). | Ajustado a `#64748B` en `_forms.css`. | **Parcialmente corregido** (revisar etiquetas cian `#06B6D4` en modo claro) |
| **Responsive Overflow** | `.backup-table` sin contenedor `.overflow-x-auto`; `<x-print-dropdown>` centrado con `left: 50%` desbordaba en 320px–480px. | Envoltorio `.overflow-x-auto` en `configuracion/index.blade.php` y menú alineado `right: 0` con `max-width: calc(100vw - 1.5rem)`. | **Corregido y comprobado** |

## 2. Brechas Pendientes (No Bloqueantes para Operación, Recomendadas para Certificación WCAG Completa)
- **1.3.1 / 3.3.2:** Asociar explícitamente `for=`/`id=` en los formularios Blade que aún colocan `<label>` sin `for=` y añadir `aria-label` a filtros de búsqueda.
- **1.3.1:** Promover encabezados principales de vistas de `<h2>`/`<h3>` a `<h1>` manteniendo el estilo visual.
- **2.5.8 Target Size:** Ampliar área táctil de los indicadores del carrusel del Dashboard de `10×10px` a `>= 24×24px`.
- **Compatibilidad de navegadores:** Chrome, Edge, Firefox y Safari físicos en resoluciones `320px–2560px` figuran como **NO VERIFICADO** en navegador real en esta sesión (solo validación estática CSS/HTML y pruebas Dusk/Feature existentes).
