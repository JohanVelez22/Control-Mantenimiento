/**
 * WolfCore System — Escáner Universal de Códigos de Barras (Pistola USB/BT + Cámara).
 *
 * - Pistola USB/Bluetooth: intercepta Enter en campos `data-barcode-input` (evita envío
 *   accidental de formularios) y opcionalmente captura ráfagas rápidas (<65ms/tecla)
 *   cuando la pantalla activa `data-barcode-global="true"`.
 * - Cámara: utiliza la API nativa `BarcodeDetector` (Chrome/Edge/Android bajo HTTPS o localhost)
 *   dentro de un modal Liquid Glass accesible, liberando siempre la cámara al cerrar.
 */

function playScanBeep(ok = true) {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = ok ? 'sine' : 'sawtooth';
        osc.frequency.value = ok ? 1046 : 260;
        gain.gain.value = 0.06;
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + (ok ? 0.08 : 0.16));
    } catch (_) {
        // Silencioso si el navegador bloquea Web Audio
    }
}

export async function lookupStockByBarcode(codigo) {
    const clean = String(codigo || '').trim();
    if (!clean) {
        return { found: false, message: 'Código vacío.' };
    }
    const res = await fetch('/api/stocks/por-codigo?codigo=' + encodeURIComponent(clean), {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
    const data = await res.json().catch(() => ({ found: false, message: 'Error al consultar el código.' }));
    return data;
}

let activeStream = null;
let activeRaf = null;

function stopCameraResources() {
    if (activeRaf) {
        cancelAnimationFrame(activeRaf);
        activeRaf = null;
    }
    if (activeStream) {
        activeStream.getTracks().forEach((t) => t.stop());
        activeStream = null;
    }
}

export function closeBarcodeCameraModal() {
    stopCameraResources();
    const modal = document.getElementById('wc-barcode-camera-modal');
    if (modal) {
        modal.classList.add('hidden');
        const video = modal.querySelector('video');
        if (video) video.srcObject = null;
    }
}

export async function openBarcodeCameraModal(onDetected) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const msg = 'La cámara requiere HTTPS o localhost en este navegador. Puedes usar la pistola lectora USB/Bluetooth directamente.';
        if (typeof window.showToast === 'function') window.showToast(msg, 'error');
        else alert(msg);
        return;
    }

    if (typeof window.BarcodeDetector === 'undefined') {
        const msg = 'Tu navegador no soporta detección nativa por cámara (BarcodeDetector). Usa Chrome/Edge actualizado o la pistola lectora USB/Bluetooth.';
        if (typeof window.showToast === 'function') window.showToast(msg, 'error');
        else alert(msg);
        return;
    }

    let modal = document.getElementById('wc-barcode-camera-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'wc-barcode-camera-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'wc-barcode-camera-title');
        modal.className = 'fixed inset-0 z-[99998] bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4 hidden no-print';
        modal.innerHTML = `
            <div class="ts-modal-card w-full max-w-md p-5 rounded-2xl space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h3 id="wc-barcode-camera-title" class="text-base font-black text-slate-800 dark:text-white flex items-center gap-2">
                        <span>📷</span> Escanear Código de Barras
                    </h3>
                    <button type="button" id="wc-barcode-camera-close" aria-label="Cerrar cámara" class="btn-ghost px-2.5 py-1 text-sm font-bold">✕</button>
                </div>
                <div class="relative rounded-xl overflow-hidden bg-black aspect-video flex items-center justify-center">
                    <video id="wc-barcode-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
                    <div class="pointer-events-none absolute inset-x-6 top-1/2 -translate-y-1/2 h-16 border-2 border-emerald-400/80 rounded-lg shadow-[0_0_0_9999px_rgba(0,0,0,0.28)]"></div>
                </div>
                <p id="wc-barcode-camera-status" class="text-xs text-center font-semibold text-slate-600 dark:text-slate-300">
                    Apunta la cámara al código de barras del producto...
                </p>
            </div>
        `;
        document.body.appendChild(modal);
        modal.querySelector('#wc-barcode-camera-close')?.addEventListener('click', closeBarcodeCameraModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeBarcodeCameraModal();
        });
    }

    modal.classList.remove('hidden');
    const video = modal.querySelector('#wc-barcode-video');
    const statusEl = modal.querySelector('#wc-barcode-camera-status');

    try {
        activeStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false,
        });
        video.srcObject = activeStream;
        await video.play();

        const detector = new window.BarcodeDetector({
            formats: ['code_128', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_39', 'qr_code'],
        });

        let lastTick = 0;
        const scanLoop = async (ts) => {
            if (!activeStream) return;
            if (ts - lastTick >= 180 && video.readyState >= 2) {
                lastTick = ts;
                try {
                    const barcodes = await detector.detect(video);
                    if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                        const code = String(barcodes[0].rawValue).trim();
                        playScanBeep(true);
                        closeBarcodeCameraModal();
                        if (typeof onDetected === 'function') onDetected(code);
                        return;
                    }
                } catch (_) {
                    // Continuar intentando en el siguiente frame
                }
            }
            activeRaf = requestAnimationFrame(scanLoop);
        };
        activeRaf = requestAnimationFrame(scanLoop);
    } catch (err) {
        if (statusEl) {
            statusEl.textContent = 'No se pudo acceder a la cámara. Verifique permisos del navegador.';
        }
        stopCameraResources();
    }
}

export function initBarcodeInputs() {
    // 1) Campos dedicados con pistola: interceptar Enter para no enviar formularios por accidente
    document.querySelectorAll('[data-barcode-input]').forEach((input) => {
        if (input.dataset.barcodeBound === 'true') return;
        input.dataset.barcodeBound = 'true';

        input.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            e.stopPropagation();
            const code = String(input.value || '').trim();
            if (!code) return;

            const keep = input.dataset.barcodeKeep === 'true';
            if (!keep) input.value = '';

            document.dispatchEvent(new CustomEvent('wolfcore:barcode-scanned', {
                detail: { codigo: code, source: input },
            }));
        });
    });

    // 2) Botones de cámara declarativos (`data-barcode-camera-target="#id"` o evento global)
    document.querySelectorAll('[data-barcode-camera]').forEach((btn) => {
        if (btn.dataset.barcodeCamBound === 'true') return;
        btn.dataset.barcodeCamBound = 'true';

        btn.addEventListener('click', () => {
            const targetSelector = btn.getAttribute('data-barcode-camera-target');
            openBarcodeCameraModal((code) => {
                if (targetSelector) {
                    const target = document.querySelector(targetSelector);
                    if (target) {
                        target.value = code.toUpperCase();
                        target.dispatchEvent(new Event('input', { bubbles: true }));
                        target.focus();
                    }
                }
                if (btn.getAttribute('data-barcode-camera-emit') !== 'false') {
                    document.dispatchEvent(new CustomEvent('wolfcore:barcode-scanned', {
                        detail: { codigo: code, source: btn },
                    }));
                }
            });
        });
    });

    // 3) Escucha global de pistola USB/BT en pantallas POS (`data-barcode-global="true"`)
    if (document.querySelector('[data-barcode-global="true"]') && !window.__wcGlobalBarcodeBound) {
        window.__wcGlobalBarcodeBound = true;
        let buffer = '';
        let lastKeyAt = 0;

        document.addEventListener('keydown', (e) => {
            const tag = (document.activeElement?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || document.activeElement?.isContentEditable) {
                return;
            }
            const now = Date.now();
            if (now - lastKeyAt > 80) {
                buffer = '';
            }
            lastKeyAt = now;

            if (e.key === 'Enter') {
                if (buffer.length >= 3) {
                    e.preventDefault();
                    const scanned = buffer.trim();
                    buffer = '';
                    document.dispatchEvent(new CustomEvent('wolfcore:barcode-scanned', {
                        detail: { codigo: scanned, source: 'pistol-global' },
                    }));
                } else {
                    buffer = '';
                }
                return;
            }

            if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                buffer += e.key;
            }
        });
    }
}

window.lookupStockByBarcode = lookupStockByBarcode;
window.openBarcodeCameraModal = openBarcodeCameraModal;
window.closeBarcodeCameraModal = closeBarcodeCameraModal;
window.playScanBeep = playScanBeep;

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', initBarcodeInputs);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeBarcodeCameraModal();
    });
}
