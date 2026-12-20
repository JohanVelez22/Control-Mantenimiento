# 12 — Sistema de Diseño (Design System Liquid Glass)

## 1. Arquitectura de Tokens y Parciales (`resources/css/glass/`)

| Archivo | Responsabilidad |
|---|---|
| `_tokens.css` | Paleta semántica (claro/oscuro), radios, sombras, tipografía y variables de superficie translúcida |
| `_cards.css` | Tarjetas `.glass-card`, elevaciones y bordes especulares |
| `_forms.css` | Inputs `.glass-input`, placeholders (`#64748B`), checkboxes, radios y `.ts-password-toggle` con `:focus-visible` |
| `_tables.css` | Tablas financieras homogéneas con encabezados claros y estados semánticos |
| `_buttons.css` | Botones primarios, secundarios, ghost y semánticos (peligro/éxito/advertencia) |
| `_modals.css` | Overlays y tarjetas modales `.ts-modal-card` |
| `_sidebar.css` / `_topbar.css` | Navegación lateral, drawer móvil y barra superior de notificaciones |
| `_pills.css` | Badges de estado semántico |
| `_tomselect.css` / `_flatpickr.css` | Integración visual Liquid Glass para selectores y calendarios self-hosted |
| `_animations.css` | Transiciones discretas, `:focus-visible`, `@media (prefers-reduced-motion: reduce)` y `@supports not (backdrop-filter)` |
| `_responsive.css` / `_print.css` | Adaptación móvil y estilos limpios de impresión sin efectos de vidrio |
| `_utilities.css` | Utilidades auxiliares |

## 2. Reglas de Consistencia Verificadas
- **Tema claro principal** con superficies legibles en tablas financieras y formularios extensos.
- **Componentes Blade reutilizables:** `<x-icon>`, `<x-modal>`, `<x-table>`, `<x-print-dropdown>`, `<x-whatsapp-link>`.
- **Catálogo interno:** Disponible en `/design-system` exclusivamente en `local` y `testing` (bloqueado en producción, verificado por `DesignSystemCatalogTest`).
- **Activos compilados:** `app.css` (`13.83 kB` gz), `glass.css` (`34.39 kB` gz), `app.js` (`1.53 kB` gz) — compilación Vite `2.46s`.
