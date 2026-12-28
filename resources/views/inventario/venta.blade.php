@extends('layouts.app')
@section('content')
<div class="max-w-7xl mx-auto">
 <div class="glass-card p-6 md:p-6">
 <div class="flex items-center gap-3 mb-8">
 <a href="{{ route('inventario.facturas') }}" class="btn-ghost text-xl" title="Volver" aria-label="Volver">⬅️</a>
 <div>
 <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight">🛒 Registrar Venta de Inventario</h1>
 <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">Vende productos, descuenta del stock y genera ingreso</p>
 </div>
 </div>

 <form action="{{ route('inventario.venta.store') }}" method="POST" id="venta-form" class="space-y-5">
 @csrf

 <div class="flex flex-col md:flex-row gap-5">
 <div class="col-factura-header">
 <label class="field-label whitespace-nowrap">N° Factura</label>
 <input type="text" value="{{ $nextFactura ?? 'VT-...' }}" readonly class="glass-input font-mono font-bold bg-white/40 dark:bg-black/20 text-emerald-600 dark:text-emerald-400 text-left pl-3 cursor-not-allowed w-full" style="width: 7rem !important;">
 </div>
 <div class="w-full flex-1 min-w-0">
 <label class="field-label">Cliente / Proveedor <span class="text-red-500 font-bold">*</span></label>
 <select name="facturable_global" required class="glass-input focus:ring-emerald-500" data-placeholder="Buscar cliente o proveedor...">
 <option value="">Buscar cliente o proveedor...</option>
 @foreach($clientes as $c)
 <option value="Cliente:{{ $c->id }}" data-tipo="{{ $c->tipo_cliente }}" {{ old('facturable_global') == "Cliente:{$c->id}" ? 'selected' : '' }}>
 👤 Cliente: {{ $c->nombre }} ({{ $c->identificacion }}){{ $c->tipo_cliente === 'tecnico' ? ' 🛠️ Técnico' : '' }}
 </option>
 @endforeach
 @foreach($proveedores as $prov)
 <option value="Proveedor:{{ $prov->id }}" data-tipo="proveedor" {{ old('facturable_global') == "Proveedor:{$prov->id}" ? 'selected' : '' }}>
 🏢 Proveedor: {{ $prov->nombre_razon_social }} ({{ $prov->identificacion }})
 </option>
 @endforeach
 </select>
 @error('facturable_global') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
 </div>
 <div class="col-fecha-header">
 <label class="field-label">Fecha <span class="text-red-500 font-bold">*</span></label>
 <input type="date" name="fecha" required value="{{ old('fecha', date('Y-m-d')) }}" class="glass-input reportes-date-input focus:ring-emerald-500" style="width: 8.5rem !important;">
 @error('fecha') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
 </div>
 </div>

 {{-- Tabla de ítems --}}
 <div>
 <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4" data-barcode-global="true">
 <h3 class="font-bold text-lg text-slate-800 dark:text-white flex items-center gap-2">
 <span>🛍️</span> Artículos a Vender
 </h3>
 <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
  <div class="relative flex-1 sm:w-64">
   <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm pointer-events-none select-none" aria-hidden="true">🔫</span>
   <input type="text" id="barcode-scan-venta" data-barcode-input autocomplete="off" aria-label="Escanear código de barras con pistola" placeholder="Escanear código de barras..." class="glass-input pl-9 pr-3 py-2 text-sm font-mono font-bold w-full">
  </div>
  <button type="button" data-barcode-camera class="btn-ghost px-3 py-2 text-sm font-bold shrink-0" title="Escanear con cámara" aria-label="Escanear código de barras con cámara">📷</button>
  <button type="button" onclick="agregarFila()" class="btn-add w-full sm:w-auto justify-center">
  ➕ Agregar artículo
  </button>
 </div>
 </div>

    <div class="overflow-x-auto max-h-[366px] overflow-y-auto scroll-pt-[36px] content-scroll items-table-container" style="overflow-y: auto !important; scroll-behavior: smooth;">
 <table class="ts-table w-full table-fixed" id="items-table">
        <thead>
            <tr>
                <th class="w-auto px-2 py-3">Artículo del Stock</th>
                <th class="w-32 text-center px-2 py-3">Cant.</th>
                <th class="w-48 text-right px-3 py-3">Precio Un. ($)</th>
                <th class="w-48 text-center px-3 py-3">Subtotal</th>
                <th class="col-accion text-center py-3"></th>
            </tr>
        </thead>
        <tbody id="items-body">
            <tr class="item-row bg-transparent">
                <td class="align-middle">
                    <select name="items[0][stock_id]" required class="stock-select glass-input w-full focus:ring-emerald-500" data-placeholder="Seleccionar producto...">
                        <option value="">Seleccionar producto...</option>
                        @foreach($stocks as $s)
                            <option value="{{ $s->id }}" data-precio-compra="{{ $s->precio_compra }}" data-precio-venta="{{ $s->precio_venta }}" data-precio-tecnico="{{ $s->precio_tecnico > 0 ? $s->precio_tecnico : $s->precio_venta }}" data-stock="{{ $s->cantidad }}">
                                {{ $s->producto }} (Disp: {{ $s->cantidad }}) — P.Venta: $ {{ number_format($s->precio_venta, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td class="align-middle text-center">
                    <input type="number" name="items[0][cantidad]" min="1" value="1" required class="cantidad-input glass-input text-center focus:ring-emerald-500 w-full font-bold">
                </td>
                <td class="align-middle">
                    <input type="text" name="items[0][precio_unitario]" id="precio_unitario_real_0" value="0" required class="hidden">
                    <div class="relative">
                        <input type="text" id="precio_unitario_visual_0" value="0" oninput="window.formatCurrencyDual(this, 'precio_unitario_real_0'); recalcular()" required class="precio-input glass-input text-right focus:ring-emerald-500 font-bold text-slate-800 dark:text-white transition-all w-full">
                        <div class="alerta-costo-badge hidden text-[10px] font-bold text-red-500 dark:text-red-400 text-right items-center justify-end gap-1 whitespace-nowrap overflow-hidden text-ellipsis absolute right-1 top-full pointer-events-none uppercase tracking-wider">
                            <span>⚠️ MENOR AL COSTO (<span class="costo-ref font-black">$ 0</span>)</span>
                        </div>
                    </div>
                </td>
                <td class="text-center font-black text-emerald-600 dark:text-emerald-400 text-base subtotal-cell px-3 whitespace-nowrap overflow-hidden text-ellipsis align-middle">
                    $ 0
                </td>
                <td class="col-accion text-center align-middle">
                    <button type="button" onclick="eliminarFila(this)" class="btn-danger btn-icon shadow-sm hover:scale-105 transition-all inline-flex items-center justify-center" title="Eliminar ítem" aria-label="Eliminar ítem">🗑️</button>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="border-0 bg-transparent">
                <td colspan="3" class="py-2 text-right pr-2 border-0 align-middle">
                    <span class="font-bold text-gray-500 uppercase tracking-widest text-xs whitespace-nowrap">Total Documento:</span>
                </td>
                <td class="py-2 text-right pr-3 border-0 align-middle">
                    <span class="font-black text-2xl text-emerald-600 dark:text-emerald-400 whitespace-nowrap" id="total-display">$ 0</span>
                </td>
                <td class="py-2 border-0 align-middle"></td>
            </tr>
        </tfoot>
    </table>
 </div>
 </div>

 {{-- Pago y observaciones --}}
 <div class="flex flex-col md:flex-row justify-center gap-5">
<div class="text-center w-full md:w-1/2">
  <label class="field-label text-center block">Total Recibido Ahora <span class="text-red-500 font-bold">*</span></label>
  <input type="text" name="total_pagado" id="total_pagado_real" value="{{ old('total_pagado', 0) }}" required class="hidden">
  <input type="text" id="total_pagado_visual" value="{{ number_format((float) old('total_pagado', 0), 0, ',', '.') }}" data-manual="{{ old('total_pagado') !== null ? '1' : '' }}" aria-label="Valor pagado ahora" oninput="this.dataset.manual = '1'; window.formatCurrencyDual(this, 'total_pagado_real'); recalcular()" required 
  class="glass-input text-2xl font-black text-center focus:ring-emerald-500 py-3 text-emerald-600 dark:text-emerald-400">
  <div class="mt-3 flex items-center justify-center gap-2">
    <label for="tipo_pago" class="text-xs font-bold text-gray-500 dark:text-gray-400">Medio de pago</label>
    <select name="tipo_pago" id="tipo_pago" class="glass-input no-tomselect !w-auto py-1.5 text-sm">
      <option value="efectivo" {{ old('tipo_pago', 'efectivo') === 'efectivo' ? 'selected' : '' }}>💵 Efectivo</option>
      <option value="consignacion" {{ old('tipo_pago') === 'consignacion' ? 'selected' : '' }}>🏦 Consignación / Transferencia</option>
    </select>
  </div>
  @error('tipo_pago') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
  <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 font-medium leading-tight">Si recibes menos del total, el estado quedará como <strong>Pendiente de Cobro</strong> y se registrará la deuda contable del cliente.</p>
</div>
 <div id="saldo-preview" class="hidden w-full md:w-1/2 flex-col justify-center items-center bg-yellow-500/10 border border-yellow-500/30 rounded-xl p-4 transition-all">
 <p class="text-xs font-bold text-yellow-700 dark:text-yellow-400 mb-1 tracking-wide uppercase">⚠️ Saldo por Cobrar</p>
 <p class="text-2xl font-black text-yellow-600 dark:text-yellow-500" id="saldo-display">$ 0</p>
 </div>
 </div>

 <div>
 <label class="field-label">Observaciones</label>
 <textarea name="observaciones" rows="2" class="glass-input resize-y focus:ring-emerald-500" placeholder="Notas sobre la venta (ej: autorización de descuentos especiales)...">{{ old('observaciones') }}</textarea>
 </div>

 {{-- Banner preventivo si se detecta venta bajo costo --}}
  <div id="banner-alerta-bajo-costo" class="hidden mb-5 p-4 md:p-5 rounded-2xl bg-amber-500/5 dark:bg-amber-500/[0.06] border border-amber-500/20 dark:border-amber-500/20 backdrop-blur-xl shadow-sm transition-all flex-col">
      <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-lg bg-amber-500/10 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center text-base font-bold shadow-inner shrink-0">
                  <span class="inline-flex items-center justify-center leading-none select-none" style="transform: translateY(-1.5px);">⚠️</span>
              </span>
              <h4 class="font-bold text-slate-800 dark:text-amber-300 text-sm sm:text-base leading-tight">
                  Advertencia de Margen Negativo
              </h4>
          </div>
          <span class="text-xs font-semibold px-3 py-1 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20">
              Venta por debajo del costo
          </span>
      </div>
      <div class="mt-4">
          <p class="text-xs sm:text-[13px] text-slate-600 dark:text-slate-300 font-medium leading-relaxed">
              Hay uno o más productos con precio de venta inferior a su costo de adquisición. Puedes procesar la venta si se trata de un descuento autorizado o liquidación, pero generará margen negativo en caja.
          </p>
      </div>
  </div>

        <div class="flex flex-col sm:flex-row items-center justify-end gap-3 mt-0 pt-0">
            <a href="{{ route('inventario.facturas') }}" class="btn-cancel w-full sm:w-auto justify-center text-center"><span>✕</span><span>Cancelar</span></a>
            <button type="submit" class="btn-venta w-full sm:w-auto justify-center">🛒 Procesar Venta</button>
        </div>
 </form>
 </div>
</div>

@php
 $stocksJson = $stocks->map(fn($s) => [
 'id' => $s->id,
 'nombre' => $s->producto,
 'precio_compra' => (float) $s->precio_compra,
 'precio_venta' => (float) $s->precio_venta,
 'precio_tecnico' => (float) ($s->precio_tecnico > 0 ? $s->precio_tecnico : $s->precio_venta),
 'cantidad' => $s->cantidad,
 ])->values()->all();
@endphp
<script>
let filaIndex = 1;
const stocksData = @json($stocksJson);

function esTecnicoActual() {
    const selCliente = document.querySelector('select[name="facturable_global"]');
    if (!selCliente) return false;
    const opt = selCliente.options[selCliente.selectedIndex];
    return opt ? opt.dataset.tipo === 'tecnico' : false;
}

function getPrecioStock(stock) {
    if (!stock) return 0;
    return esTecnicoActual() ? stock.precio_tecnico : stock.precio_venta;
}

const escapeHtml = window.escapeHtml || function(text) {
    if (text === null || text === undefined) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
};

function stockSelectOptions() {
    const esTec = esTecnicoActual();
    return stocksData.map(s => {
      const p = esTec ? s.precio_tecnico : s.precio_venta;
      const labelTag = esTec ? '🔧 P.Técnico' : 'P.Venta';
      return `<option value="${s.id}" data-precio-compra="${s.precio_compra}" data-precio-venta="${s.precio_venta}" data-precio-tecnico="${s.precio_tecnico}" data-stock="${s.cantidad}">${escapeHtml(s.nombre)} (Disp: ${s.cantidad}) — ${labelTag}: $ ${window.formatNumber(p)}</option>`;
    }).join('');
}

function agregarFila() {
  const tbody = document.getElementById('items-body');
  const tr = document.createElement('tr');
  tr.className = 'item-row bg-transparent';
  tr.innerHTML = `
  <td class="align-middle">
   <select name="items[${filaIndex}][stock_id]" required class="stock-select glass-input focus:ring-emerald-500 w-full" data-placeholder="Seleccionar producto...">
   <option value="">Seleccionar producto...</option>
  ${stockSelectOptions()}
  </select>
  </td>
  <td class="align-middle text-center">
  <input type="number" name="items[${filaIndex}][cantidad]" min="1" value="1" required class="cantidad-input glass-input text-center focus:ring-emerald-500 w-full font-bold">
  </td>
  <td class="align-middle">
  <input type="text" name="items[${filaIndex}][precio_unitario]" id="precio_unitario_real_${filaIndex}" value="0" required class="hidden">
  <div class="relative">
      <input type="text" id="precio_unitario_visual_${filaIndex}" value="0" oninput="window.formatCurrencyDual(this, 'precio_unitario_real_${filaIndex}'); recalcular()" required class="precio-input glass-input text-right focus:ring-emerald-500 font-bold text-slate-800 dark:text-white transition-all w-full">
      <div class="alerta-costo-badge hidden text-[10px] font-bold text-red-500 dark:text-red-400 text-right items-center justify-end gap-1 whitespace-nowrap overflow-hidden text-ellipsis absolute right-1 top-full pointer-events-none uppercase tracking-wider">
          <span>⚠️ MENOR AL COSTO (<span class="costo-ref font-black">$ 0</span>)</span>
      </div>
  </div>
  </td>
    <td class="text-center font-black text-emerald-600 dark:text-emerald-400 text-base subtotal-cell px-3 whitespace-nowrap overflow-hidden text-ellipsis align-middle">$ 0</td>
    <td class="col-accion text-center align-middle">
        <button type="button" onclick="eliminarFila(this)" class="btn-danger btn-icon shadow-sm hover:scale-105 transition-all inline-flex items-center justify-center" title="Eliminar ítem" aria-label="Eliminar ítem">🗑️</button>
    </td>`;
  tbody.appendChild(tr);
  filaIndex++;
  bindFila(tr);

  // Inicializar TomSelect en el nuevo select
  const newSelect = tr.querySelector('.stock-select');
  if (newSelect && typeof window.initGlassTomSelect === 'function') {
    window.initGlassTomSelect(newSelect);
  }

  // Auto-scroll al nuevo ítem añadido para que el usuario siempre lo vea
  const scrollBox = tbody.closest('.overflow-y-auto');
  setTimeout(() => {
    if (scrollBox && scrollBox.scrollHeight > scrollBox.clientHeight) {
      scrollBox.scrollTo({ top: scrollBox.scrollHeight, behavior: 'smooth' });
    }
  }, 60);
}

function eliminarFila(btn) {
  if (document.querySelectorAll('.item-row').length === 1) {
    if (typeof window.showToast === 'function') {
      window.showToast('Debe haber al menos un ítem en la venta.', 'error');
    } else {
      alert('Debe haber al menos un ítem en la venta.');
    }
    return;
  }
  btn.closest('tr').remove();
  recalcular();
}

function bindFila(tr) {
  const sel = tr.querySelector('.stock-select');
  const cant = tr.querySelector('.cantidad-input');
  const precioVisual = tr.querySelector('[id^="precio_unitario_visual_"]');
  const precioReal = tr.querySelector('[id^="precio_unitario_real_"]');
  const aplicarTopeStock = () => {
    const stock = stocksData.find(s => s.id == sel.value);
    if (stock) {
      // Tope en el navegador: evita enviar más unidades de las disponibles
      cant.max = stock.cantidad;
      cant.title = 'Disponible: ' + stock.cantidad;
    } else {
      cant.removeAttribute('max');
    }
  };
  sel.addEventListener('change', aplicarTopeStock);
  aplicarTopeStock();
  sel.addEventListener('change', () => {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const stock = stocksData.find(s => s.id == opt.value);
    const precio = getPrecioStock(stock);
    if (precioReal) precioReal.value = precio;
    if (precioVisual) precioVisual.value = window.formatNumber(precio);
    actualizarSubtotal(tr);
  });
  cant.addEventListener('input', () => actualizarSubtotal(tr));
}

function actualizarSubtotal(tr) {
  const cant = parseFloat(tr.querySelector('.cantidad-input').value) || 0;
  const precioReal = tr.querySelector('[id^="precio_unitario_real_"]');
  const precio = parseFloat(precioReal?.value || '0') || 0;
  tr.querySelector('.subtotal-cell').textContent = '$ ' + window.formatNumber(cant * precio);
  recalcular();
}

function verificarAlertaCosto(tr) {
  const sel = tr.querySelector('.stock-select');
  if (!sel || !sel.value) return false;
  const stock = stocksData.find(s => s.id == sel.value);
  if (!stock) return false;

  const precioReal = tr.querySelector('[id^="precio_unitario_real_"]');
  const precioVisual = tr.querySelector('[id^="precio_unitario_visual_"]');
  const badge = tr.querySelector('.alerta-costo-badge');
  const costoRef = tr.querySelector('.costo-ref');

  const precioVenta = parseFloat(precioReal?.value || '0') || 0;
  const precioCompra = parseFloat(stock.precio_compra || '0') || 0;

  if (precioCompra > 0 && precioVenta > 0 && precioVenta < precioCompra) {
    if (badge) {
      if (costoRef) costoRef.textContent = '$ ' + window.formatNumber(precioCompra);
      badge.classList.remove('hidden');
      badge.classList.add('flex');
    }
    return true;
  } else {
    if (badge) {
      badge.classList.add('hidden');
      badge.classList.remove('flex');
    }
    return false;
  }
}

function recalcular() {
  let total = 0;
  let hayBajoCosto = false;
  document.querySelectorAll('.item-row').forEach(tr => {
    const cant = parseFloat(tr.querySelector('.cantidad-input')?.value || '0') || 0;
    const precioReal = tr.querySelector('[id^="precio_unitario_real_"]');
    const precio = parseFloat(precioReal?.value || '0') || 0;
    const subtotal = cant * precio;
    const subCell = tr.querySelector('.subtotal-cell');
    if (subCell) {
      subCell.textContent = '$ ' + window.formatNumber(subtotal);
    }
    total += subtotal;
    if (verificarAlertaCosto(tr)) {
      hayBajoCosto = true;
    }
  });
  document.getElementById('total-display').textContent = '$ ' + window.formatNumber(total);

  // Lo recibido sigue al total mientras el cajero no lo cambie: si lo olvidaba en 0, la venta
  // quedaba registrada como fiada sin querer. Para una venta a crédito basta con escribir el abono.
  const pagadoVisual = document.getElementById('total_pagado_visual');
  if (pagadoVisual && pagadoVisual.dataset.manual !== '1') {
    document.getElementById('total_pagado_real').value = total;
    pagadoVisual.value = window.formatNumber(total);
  }

  const banner = document.getElementById('banner-alerta-bajo-costo');
  if (banner) {
    if (hayBajoCosto) {
      banner.classList.remove('hidden');
      banner.classList.add('flex');
    } else {
      banner.classList.add('hidden');
      banner.classList.remove('flex');
    }
  }
  
  calcularSaldo(total);
}

function calcularSaldo(total) {
  const pagadoReal = document.getElementById('total_pagado_real');
  const pagado = parseFloat(pagadoReal?.value || '0') || 0;
  const saldo = total - pagado;
  const box = document.getElementById('saldo-preview');
  if (saldo > 0.01) {
    document.getElementById('saldo-display').textContent = '$ ' + window.formatNumber(Math.max(0, saldo));
    box.classList.remove('hidden');
    box.classList.add('flex');
  } else {
    box.classList.add('hidden');
    box.classList.remove('flex');
  }
}

const clienteGlobalSelect = document.querySelector('select[name="facturable_global"]');
if (clienteGlobalSelect) {
    clienteGlobalSelect.addEventListener('change', () => {
        document.querySelectorAll('.item-row').forEach(tr => {
            const sel = tr.querySelector('.stock-select');
            if (!sel || !sel.value) return;
            const stock = stocksData.find(s => s.id == sel.value);
            if (stock) {
                const nuevoPrecio = getPrecioStock(stock);
                const precioReal = tr.querySelector('[id^="precio_unitario_real_"]');
                const precioVisual = tr.querySelector('[id^="precio_unitario_visual_"]');
                if (precioReal) precioReal.value = nuevoPrecio;
                if (precioVisual) precioVisual.value = window.formatNumber(nuevoPrecio);
                actualizarSubtotal(tr);
            }
        });
    });
}

document.querySelectorAll('.item-row').forEach(bindFila);

// Restaurar los ítems enviados si el servidor rechazó el formulario (p. ej. stock
// insuficiente): antes se perdían todas las líneas y había que rehacer el documento.
// Se ejecuta en "load" porque usa TomSelect y window.formatNumber, que el layout
// inicializa al terminar de cargar la página.
(function (items) {
  if (!Array.isArray(items) || items.length === 0) return;
  window.addEventListener('load', () => {
    items.forEach((it, i) => {
      if (i > 0) agregarFila();
      const tr = document.querySelectorAll('.item-row')[i];
      if (!tr) return;
      const sel = tr.querySelector('.stock-select');
      if (sel && it.stock_id) {
        if (sel.tomselect) { sel.tomselect.setValue(String(it.stock_id), true); } else { sel.value = String(it.stock_id); }
      }
      const cant = tr.querySelector('.cantidad-input');
      if (cant && it.cantidad) cant.value = it.cantidad;
      const real = tr.querySelector('[id^="precio_unitario_real_"]');
      const visual = tr.querySelector('[id^="precio_unitario_visual_"]');
      if (real && it.precio_unitario !== undefined && it.precio_unitario !== null) {
        real.value = it.precio_unitario;
        if (visual) visual.value = window.formatNumber(parseFloat(it.precio_unitario) || 0);
      }
      actualizarSubtotal(tr);
    });
  });
})(@json(array_values(old('items', []))));
// Escáner de códigos de barras (pistola USB/BT o cámara): agrega o suma +1 en venta
document.addEventListener('wolfcore:barcode-scanned', async function (ev) {
  const codigo = ev.detail?.codigo;
  if (!codigo || typeof window.lookupStockByBarcode !== 'function') return;
  const res = await window.lookupStockByBarcode(codigo);
  if (!res.found || !res.stock) {
    if (typeof window.playScanBeep === 'function') window.playScanBeep(false);
    if (typeof window.showToast === 'function') window.showToast(res.message || 'Producto no encontrado.', 'error');
    return;
  }
  const st = res.stock;
  if (st.cantidad <= 0) {
    if (typeof window.playScanBeep === 'function') window.playScanBeep(false);
    if (typeof window.showToast === 'function') window.showToast(`«${st.producto}» no tiene existencias disponibles.`, 'error');
    return;
  }

  // 1) Si el producto ya está en la tabla, sumar +1 respetando stock disponible
  const filas = Array.from(document.querySelectorAll('#items-body .item-row'));
  const existente = filas.find((tr) => String(tr.querySelector('.stock-select')?.value || '') === String(st.id));
  if (existente) {
    const cantInput = existente.querySelector('.cantidad-input');
    const actual = parseInt(cantInput?.value || '1', 10) || 1;
    if (actual + 1 > st.cantidad) {
      if (typeof window.playScanBeep === 'function') window.playScanBeep(false);
      if (typeof window.showToast === 'function') window.showToast(`Stock máximo alcanzado para «${st.producto}» (${st.cantidad} disp.).`, 'error');
      return;
    }
    cantInput.value = actual + 1;
    cantInput.dispatchEvent(new Event('input', { bubbles: true }));
    if (typeof window.playScanBeep === 'function') window.playScanBeep(true);
    if (typeof window.showToast === 'function') window.showToast(`+1 ${st.producto} (${actual + 1} uds.)`, 'success');
    return;
  }

  // 2) Reutilizar fila vacía o crear una nueva
  let filaDestino = filas.find((tr) => !tr.querySelector('.stock-select')?.value);
  if (!filaDestino) {
    agregarFila();
    const nuevas = document.querySelectorAll('#items-body .item-row');
    filaDestino = nuevas[nuevas.length - 1];
  }
  const sel = filaDestino?.querySelector('.stock-select');
  if (sel) {
    if (sel.tomselect) {
      sel.tomselect.setValue(String(st.id));
    } else {
      sel.value = String(st.id);
      sel.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (typeof window.playScanBeep === 'function') window.playScanBeep(true);
    if (typeof window.showToast === 'function') window.showToast(`Agregado: ${st.producto}`, 'success');
  }
});
</script>
@endsection
