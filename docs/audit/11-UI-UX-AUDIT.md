# 11 — Auditoría UI/UX Estilo Apple Liquid Glass (Fase 9)

## 1. Diagnóstico Visual y Consistencia

El sistema cuenta con una arquitectura CSS modular Liquid Glass (`resources/css/glass/`, 16 parciales compilados vía Vite a `glass.css` de `34.39 kB` gzip) y un catálogo de componentes en `/design-system` (solo entornos `local`/`testing`).

### Correcciones Aplicadas en esta Auditoría
1. **Fallback Liquid Glass sin `backdrop-filter` (`P1-UI-6`):** Añadido bloque `@supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px)))` en `resources/css/glass/_animations.css` elevando opacidad al `96%` en `.glass-card`, `.ts-modal-card`, `#notif-panel`, `.ts-dropdown` y `.flatpickr-calendar` para preservar contraste y legibilidad en navegadores o dispositivos sin desenfoque por hardware.
2. **Reducción de movimiento (`P2-UI-7`):** Añadido `@media (prefers-reduced-motion: reduce)` en `_animations.css` desactivando `scroll-behavior: smooth`, animaciones infinitas y transiciones largas.
3. **Eliminación de DOM XSS en Configuración/Respaldos (`P1-UI-5`):** Escapados todos los campos dinámicos en `renderBackupFiles()` y modales de `configuracion/index.blade.php`, reemplazando `onclick` inline por delegación de eventos `data-backup-action` + `data-backup-file`.
4. **Bug de listeners duplicados en `<x-modal>` (`P2-UI-11`):** Envuelto `@push('scripts')` en `@once` dentro de `resources/views/components/modal.blade.php`.
5. **Componente `<x-print-dropdown>` (`P2-UI-11`):** Migrado de `Configuracion::first()` a `Configuracion::getGlobal()`, agregados atributos ARIA (`aria-haspopup`, `aria-expanded`, `aria-controls`, `role="menu"`) y alineación `right: 0` + `max-width: calc(100vw - 1.5rem)` para evitar desbordamiento móvil.
6. **Contraste de placeholders (`P2-UI-8`):** Oscurecido `.glass-input::placeholder` de `#94A3B8` a `#64748B` en `_forms.css`.

## 2. Deuda Visual / Mantenibilidad Residual (P2–P4)
- `_buttons.css` (3,557 líneas) y `_utilities.css` (4,226 líneas) concentran `4,028` declaraciones `!important`. Se recomienda refactorización incremental por módulos con validación visual pantalla a pantalla en futuras iteraciones (sin impacto funcional actual).
- `resources/views/layouts/app.blade.php` (~2,200 líneas) contiene JS inline; extraerlo a módulos ES en `resources/js/` permitirá además retirar `'unsafe-inline'` de la CSP.
- **Limitación verificada:** La inspección visual se realizó sobre código fuente CSS/Blade/JS y compilación Vite; no se ejecutó captura visual en Chrome/Firefox/Safari real en esta sesión (marcado como *Parcialmente comprobado*).
