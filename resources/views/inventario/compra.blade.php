@extends('layouts.app')
@section('content')
<div class="max-w-7xl mx-auto">
 <div class="glass-card p-6 md:p-6">
 <div class="flex items-center gap-3 mb-8">
 <a href="{{ route('inventario.facturas') }}" class="btn-ghost text-xl" title="Volver" aria-label="Volver">⬅️</a>
 <div>
 <h2 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight">📦 Registrar Compra de Inventario</h2>
 <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">Ingresa productos al stock y genera la orden de pago</p>
 </div>
 </div>

 <form action="{{ route('inventario.compra.store') }}" method="POST" id="compra-form" class="space-y-5">
 @csrf

 {{-- Datos de la compra --}}
 <div class="flex flex-col md:flex-row gap-5">
 <div class="col-factura-header">
 <label class="field-label whitespace-nowrap">N° Factura</label>
 <input type="text" value="{{ $nextFactura ?? 'CP-...' }}" readonly class="glass-input font-mono font-bold bg-white/40 dark:bg-black/20 text-orange-600 dark:text-orange-400 text-left pl-3 cursor-not-allowed w-full" style="width: 7rem !important;">
 </div>
 <div class="w-full flex-1 min-w-0">
 <label class="field-label">Proveedor / Cliente <span class="text-red-500 font-bold">*</span></label>
 <select name="facturable_global" required class="glass-input focus:ring-orange-500" data-placeholder="Buscar proveedor o cliente...">
 <option value="">Buscar proveedor o cliente...</option>
 @foreach($proveedores as $prov)
 <option value="Proveedor:{{ $prov->id }}" {{ old('facturable_global') == "Proveedor:{$prov->id}" ? 'selected' : '' }}>
 🏢 Proveedor: {{ $prov->nombre_razon_social }} ({{ $prov->identificacion }})
 </option>
 @endforeach
  @foreach($clientes as $cli)
  <option value="Cliente:{{ $cli->id }}" {{ old('facturable_global') == "Cliente:{$cli->id}" ? 'selected' : '' }}>
  👤 Cliente: {{ $cli->nombre }} ({{ $cli->identificacion ?? 'Cliente' }}){{ $cli->tipo_cliente === 'tecnico' ? ' 🛠️ Técnico' : '' }}
  </option>
  @endforeach
 </select>
 @error('facturable_global') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
 </div>
 <div class="col-fecha-header">
 <label class="field-label">Fecha <span class="text-red-500 font-bold">*</span></label>
 <input type="date" name="fecha" required value="{{ old('fecha', date('Y-m-d')) }}" class="glass-input reportes-date-input focus:ring-orange-500" style="width: 8.5rem !important;">
 @error('fecha') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
 </div>
 </div>

 {{-- Tabla de ítems --}}
 <div>
 <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4" data-barcode-global="true">
 <h3 class="font-bold text-lg text-slate-800 dark:text-white flex items-center gap-2">
 <span>🏷️</span> Artículos Comprados
 </h3>
 <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
  <div class="relative flex-1 sm:w-64">
   <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm pointer-events-none select-none" aria-hidden="true">🔫</span>
   <input type="text" id="barcode-scan-compra" data-barcode-input autocomplete="off" aria-label="Escanear código de barras con pistola" placeholder="Escanear código de barras..." class="glass-input pl-9 pr-3 py-2 text-sm font-mono font-bold w-full">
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
            {{-- Fila base --}}
            <tr class="item-row bg-transparent">
                <td class="align-middle">
                    <select name="items[0][stock_id]" required class="stock-select glass-input focus:ring-orange-500 w-full" data-placeholder="Seleccionar producto...">
                        <option value="">Seleccionar producto...</option>
                        @foreach($stocks as $s)
                            <option value="{{ $s->id }}" data-precio="{{ $s->precio_compra }}">
                                {{ $s->producto }} (Stock: {{ $s->cantidad }}) — P.Compra: $ {{ number_format($s->precio_compra, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td class="align-middle text-center">
                    <input type="number" name="items[0][cantidad]" min="1" value="1" required class="cantidad-input glass-input text-center focus:ring-orange-500 w-full font-bold">
                </td>
                <td class="align-middle">
                    <input type="text" name="items[0][precio_unitario]" id="precio_unitario_real_0" value="0" required class="hidden">
                    <input type="text" id="precio_unitario_visual_0" value="0" oninput="window.formatCurrencyDual(this, 'precio_unitario_real_0'); recalcular()" required class="precio-input glass-input text-right focus:ring-orange-500 font-bold text-slate-800 dark:text-white w-full">
                </td>
                <td class="text-center font-black text-orange-600 dark:text-orange-400 text-base subtotal-cell align-middle px-3 whitespace-nowrap overflow-hidden text-ellipsis">
                    $ 0
                </td>
                <td class="col-accion align-middle text-center">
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
                    <span class="font-black text-2xl text-orange-600 dark:text-orange-400 whitespace-nowrap" id="total-display">$ 0</span>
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
  <label class="field-label text-center block">Total Pagado Ahora <span class="text-red-500 font-bold">*</span></label>
  <input type="text" name="total_pagado" id="total_pagado_real" value="{{ old('total_pagado', 0) }}" required class="hidden">
  <input type="text" id="total_pagado_visual" value="{{ number_format((float) old('total_pagado', 0), 0, ',', '.') }}" aria-label="Valor pagado ahora" oninput="window.formatCurrencyDual(this, 'total_pagado_real'); recalcular()" required 
  class="glass-input text-2xl font-black text-center focus:ring-orange-500 py-3 text-emerald-600 dark:text-emerald-400">
  <div class="mt-3 flex items-center justify-center gap-2">
    <label for="tipo_pago" class="text-xs font-bold text-gray-500 dark:text-gray-400">Medio de pago</label>
    <select name="tipo_pago" id="tipo_pago" class="glass-input no-tomselect !w-auto py-1.5 text-sm">
      <option value="efectivo" {{ old('tipo_pago', 'efectivo') === 'efectivo' ? 'selected' : '' }}>💵 Efectivo</option>
      <option value="consignacion" {{ old('tipo_pago') === 'consignacion' ? 'selected' : '' }}>🏦 Consignación / Transferencia</option>
    </select>
  </div>
  @error('tipo_pago') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
  <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 font-medium leading-tight">Si pagas menos del total, el estado quedará como <strong>Pendiente de Pago</strong> y se registrará la deuda contable.</p>
  @error('total_pagado') <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
</div>
 <div id="saldo-preview" class="hidden w-full md:w-1/2 flex-col justify-center items-center bg-yellow-500/10 border border-yellow-500/30 rounded-xl p-4 transition-all">
 <p class="text-xs font-bold text-yellow-700 dark:text-yellow-400 mb-1 tracking-wide uppercase">⚠️ Saldo por Pagar</p>
 <p class="text-3xl font-black text-yellow-600 dark:text-yellow-500" id="saldo-display">$ 0</p>
 </div>
 </div>

 <div>
 <label class="field-label">Observaciones</label>
 <textarea name="observaciones" rows="2" class="glass-input resize-y focus:ring-orange-500" placeholder="Notas sobre la compra...">{{ old('observaciones') }}</textarea>
 </div>

        <div class="flex flex-col sm:flex-row items-center justify-end gap-3 mt-0 pt-0">
            <a href="{{ route('inventario.facturas') }}" class="btn-cancel w-full sm:w-auto justify-center text-center"><span>✕</span><span>Cancelar</span></a>
            <button type="submit" class="btn-compra w-full sm:w-auto justify-center">📦 Procesar Compra</button>
        </div>
 </form>
 </div>
</div>

@php
 $stocksJson = $stocks->map(fn($s) => [
 'id' => $s->id,
 'nombre' => $s->producto,
 'precio' => $s->precio_compra,
 'cantidad' => $s->cantidad,
 ])->values()->all();
@endphp
<script>
let filaIndex = 1;
const stocksData = @json($stocksJson);

const escapeHtml = window.escapeHtml || function(text) {
    if (text === null || text === undefined) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
};

function stockSelectOptions() {
    return stocksData.map(s =>
      `<option value="${s.id}" data-precio="${s.precio}">${escapeHtml(s.nombre)} (Stock: ${s.cantidad}) — P.Compra: $ ${window.formatNumber(s.precio)}</option>`
    ).join('');
}

function agregarFila() {
 const tbody = document.getElementById('items-body');
 const tr = document.createElement('tr');
 tr.className = 'item-row bg-transparent';
tr.innerHTML = `
  <td class="align-middle">
  <select name="items[${filaIndex}][stock_id]" required class="stock-select glass-input focus:ring-orange-500 w-full" data-placeholder="Seleccionar producto...">
  <option value="">Seleccionar producto...</option>
  ${stockSelectOptions()}
  </select>
  </td>
  <td class="align-middle text-center">
  <input type="number" name="items[${filaIndex}][cantidad]" min="1" value="1" required class="cantidad-input glass-input text-center focus:ring-orange-500 w-full font-bold">
  </td>
  <td class="align-middle">
  <input type="text" name="items[${filaIndex}][precio_unitario]" id="precio_unitario_real_${filaIndex}" value="0" required class="hidden">
  <input type="text" id="precio_unitario_visual_${filaIndex}" value="0" oninput="window.formatCurrencyDual(this, 'precio_unitario_real_${filaIndex}'); recalcular()" required class="precio-input glass-input text-right focus:ring-orange-500 font-bold text-slate-800 dark:text-white w-full">
  </td>
    <td class="text-center font-black text-orange-600 dark:text-orange-400 text-base subtotal-cell align-middle px-3 whitespace-nowrap overflow-hidden text-ellipsis">$ 0</td>
    <td class="col-accion align-middle text-center">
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
 const filas = document.querySelectorAll('.item-row');
 if (filas.length === 1) {
   if (typeof window.showToast === 'function') {
     window.showToast('Debe haber al menos un ítem en la compra.', 'error');
   } else {
     alert('Debe haber al menos un ítem en la compra.');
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
  sel.addEventListener('change', () => {
    const opt = sel.options[sel.selectedIndex];
    const precio = parseInt(opt.dataset.precio || 0);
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
  const sub = cant * precio;
  tr.querySelector('.subtotal-cell').textContent = '$ ' + window.formatNumber(sub);
  recalcular();
}

function recalcular() {
  let total = 0;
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
  });
  document.getElementById('total-display').textContent = '$ ' + window.formatNumber(total);
  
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
// Escáner de códigos de barras (pistola USB/BT o cámara): agrega o suma +1 en compra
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
  const filas = Array.from(document.querySelectorAll('#items-body .item-row'));
  const existente = filas.find((tr) => String(tr.querySelector('.stock-select')?.value || '') === String(st.id));
  if (existente) {
    const cantInput = existente.querySelector('.cantidad-input');
    const actual = parseInt(cantInput?.value || '1', 10) || 1;
    cantInput.value = actual + 1;
    cantInput.dispatchEvent(new Event('input', { bubbles: true }));
    if (typeof window.playScanBeep === 'function') window.playScanBeep(true);
    if (typeof window.showToast === 'function') window.showToast(`+1 ${st.producto} (${actual + 1} uds.)`, 'success');
    return;
  }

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
