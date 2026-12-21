@extends('layouts.app')

@section('content')
<div class="space-y-4">
{{-- Tarjetas de totales Glassmorphism --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
<div class="glass-card hover-glow glass-card-emerald p-5 flex flex-col justify-center items-center relative overflow-hidden group text-center">
<p class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">📈</span> Ingresos</p>
<p class="text-2xl font-black text-slate-800 dark:text-white z-10">$ {{ number_format($totales['ingresos'], 0, ',', '.') }}</p>
</div>

<div class="glass-card hover-glow glass-card-red p-5 flex flex-col justify-center items-center relative overflow-hidden group text-center">
<p class="text-xs font-bold text-red-600 dark:text-red-400 uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">📉</span> Egresos</p>
<p class="text-2xl font-black text-slate-800 dark:text-white z-10">$ {{ number_format($totales['egresos'], 0, ',', '.') }}</p>
</div>

<div class="glass-card hover-glow glass-card-blue p-5 flex flex-col justify-center items-center relative overflow-hidden group text-center">
<p class="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">💵</span> Efectivo</p>
<p class="text-2xl font-black text-slate-800 dark:text-white z-10">$ {{ number_format($totales['efectivo'], 0, ',', '.') }}</p>
</div>

<div class="glass-card hover-glow glass-card-purple p-5 flex flex-col justify-center items-center relative overflow-hidden group text-center">
<p class="text-xs font-bold text-purple-600 dark:text-purple-400 uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">🏦</span> Banco/Consig.</p>
<p class="text-2xl font-black text-slate-800 dark:text-white z-10">$ {{ number_format($totales['consignacion'], 0, ',', '.') }}</p>
</div>

<div class="glass-card hover-glow {{ $totales['saldo'] >= 0 ? 'glass-card-teal' : 'glass-card-orange' }} p-5 flex flex-col justify-center items-center relative overflow-hidden group col-span-2 lg:col-span-1 text-center">
<p class="text-xs font-bold {{ $totales['saldo'] >= 0 ? 'text-teal-600 dark:text-teal-400' : 'text-orange-600 dark:text-orange-400' }} uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">⚖️</span> Saldo General</p>
<p class="text-2xl font-black text-slate-800 dark:text-white z-10">$ {{ number_format($totales['saldo'], 0, ',', '.') }}</p>
</div>
</div>

 {{-- Panel principal --}}
 <div class="glass-card p-6">
 <div class="flex flex-wrap justify-between items-center gap-4 mb-8">
 <div>
 <h2 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-2">
 <span class="text-3xl">💰</span> Movimientos de Caja
 </h2>
 <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">Gestión de ingresos, egresos y flujo de efectivo</p>
 </div>
   <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
   <div class="relative w-full sm:w-auto">
    <span class="absolute z-10 left-3 top-1/2 transform -translate-y-1/2 text-sm select-none pointer-events-none">🔍</span>
    <input type="text" id="search-caja" placeholder="Buscar en caja (Enter: buscar en todo)" class="glass-input pl-9 w-full sm:w-64 font-semibold" onkeydown="if(event.key === 'Enter'){ event.preventDefault(); }">
   </div>
  @if(!auth()->user()->isInvitado())
  <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 w-full sm:w-auto">
  <a href="{{ route('conceptos.index') }}" class="btn-concepts flex items-center justify-center gap-2 w-full sm:w-auto text-center">
  🏷️ <span>Gestionar Conceptos</span>
  </a>
  <a href="{{ route('caja.create') }}" class="btn-primary flex items-center justify-center gap-2 shadow-lg shadow-indigo-500/30 w-full sm:w-auto text-center">
  <span>➕</span> <span>Nuevo Movimiento</span>
  </a>
  </div>
  @endif
  </div>
 </div>

 {{-- Filtros --}}
  <form action="{{ route('caja.index') }}" method="GET" class="flex flex-wrap items-center gap-3 mb-6 p-5 glass-card no-print relative z-50">
 <select name="tipo_entidad" class="glass-input w-56 text-sm font-semibold h-[42px]" data-placeholder="Todas las entidades">
  <option value="todos" {{ request('tipo_entidad') === 'todos' || !request('tipo_entidad') ? 'selected' : '' }}>✳️ Todas las entidades</option>
  <option value="persona" {{ request('tipo_entidad') === 'persona' ? 'selected' : '' }}>👤 Solo Personas</option>
  <option value="empresa" {{ request('tipo_entidad') === 'empresa' ? 'selected' : '' }}>🏢 Solo Empresas</option>
  </select>
 <select name="tipo_movimiento" class="glass-input w-48 text-sm font-semibold h-[42px]" data-placeholder="Todos los tipos">
 <option value="todos" {{ request('tipo_movimiento') === 'todos' || !request('tipo_movimiento') ? 'selected' : '' }}>✳️ Todos los tipos</option>
 <option value="ingreso" {{ request('tipo_movimiento') === 'ingreso' ? 'selected' : '' }}>📈 Ingreso</option>
 <option value="egreso" {{ request('tipo_movimiento') === 'egreso' ? 'selected' : '' }}>📉 Egreso</option>
 </select>
 <select name="tipo_pago" class="glass-input w-48 text-sm font-semibold h-[42px]" data-placeholder="Todos los pagos">
 <option value="todos" {{ request('tipo_pago') === 'todos' || !request('tipo_pago') ? 'selected' : '' }}>✳️ Todos los pagos</option>
 <option value="efectivo" {{ request('tipo_pago') === 'efectivo' ? 'selected' : '' }}>💵 Efectivo</option>
 <option value="consignacion" {{ request('tipo_pago') === 'consignacion' ? 'selected' : '' }}>🏦 Consignación</option>
 </select>
 <div class="flex items-center gap-2">
 <input type="date" name="fecha_desde" value="{{ request('fecha_desde', date('Y-m-01')) }}" class="glass-input reportes-date-input text-sm h-[42px]" style="width: 8.5rem !important;">
 <span class="text-gray-400 text-sm">a</span>
 <input type="date" name="fecha_hasta" value="{{ request('fecha_hasta', date('Y-m-d')) }}" class="glass-input reportes-date-input text-sm h-[42px]" style="width: 8.5rem !important;">
 </div>
 <button type="submit" class="btn-primary py-2 px-4 text-sm h-[42px]">🌪️ Filtrar</button>
 <a href="{{ route('caja.index') }}" class="btn-clean text-sm h-[42px] flex items-center">🧹 Limpiar</a>
 </form>
{{-- Tabla adaptable --}}
<div class="overflow-x-auto pb-2">
<table id="tabla-caja" class="ts-table responsive-table w-full">
<thead>
<tr>
<th class="text-center">Código</th>
<th class="text-center">Fecha</th>
<th>Persona / Empresa</th>
<th>Concepto</th>
<th class="text-center">Tipo</th>
<th class="text-center">Pago</th>
<th class="text-center">Estado</th>
<th class="text-right">Monto</th>
<th class="text-center w-28">Acciones</th>
</tr>
</thead>
<tbody>
@forelse($movimientos as $m)
@php
$dim = $m->anulado ? 'opacity-60 grayscale' : '';
$dimLight = $m->anulado ? 'opacity-60' : '';
@endphp
  <tr id="caja-{{ $m->id }}" class="scroll-mt-[6.5rem]">
<td data-label="Código:" class="text-center font-bold {{ $dim }}">{{ $m->id }}</td>
<td data-label="Fecha:" class="text-center font-medium {{ $dim }}">{{ $m->fecha->format('d/m/Y') }}</td>
 <td data-label="Entidad:" class="{{ $dim }}">
 @if($m->cliente)
 <a href="{{ route('clientes.index') }}#cliente-{{ $m->cliente->id }}" class="group block" title="Ver en tabla de clientes" aria-label="Ver en tabla de clientes">
     <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
         👤 {{ $m->cliente->nombre }}
     </div>
     @if($m->cliente->identificacion)
     <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
         {{ $m->cliente->identificacion }}
     </div>
     @endif
 </a>
 @elseif($m->persona)
 <a href="{{ route('clientes.index', ['search' => $m->persona]) }}" class="group block" title="Buscar en Clientes" aria-label="Buscar en Clientes">
     <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
         👤 {{ $m->persona }}
     </div>
     <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
         Persona / Cliente
     </div>
 </a>
 @elseif($m->proveedor)
 <a href="{{ route('proveedores.index') }}#proveedor-{{ $m->proveedor->id }}" class="group block" title="Ver en tabla de proveedores" aria-label="Ver en tabla de proveedores">
     <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
         🏢 {{ $m->proveedor->nombre_razon_social }}
     </div>
     @if($m->proveedor->identificacion)
     <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
         {{ $m->proveedor->identificacion }}
     </div>
     @endif
 </a>
 @elseif($m->empresa)
 <a href="{{ route('proveedores.index', ['search' => $m->empresa]) }}" class="group block" title="Buscar en Proveedores" aria-label="Buscar en Proveedores">
     <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
         🏢 {{ $m->empresa }}
     </div>
     <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
         Empresa / Proveedor
     </div>
 </a>
 @else
 <span class="font-bold text-slate-800 dark:text-white">-</span>
 @endif
 </td>
 <td data-label="Concepto:" class="font-medium {{ $dim }}">
 {{ $m->concepto->nombre }}
 @if($m->parent_id)
 <div class="mt-1">
     <span class="inline-flex items-center gap-1 text-[10px] bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 font-bold px-2 py-0.5 rounded-full border border-blue-200 dark:border-blue-800">
         🔹 Abono a Movimiento #{{ $m->parent_id }}
     </span>
 </div>
 @endif
 </td>
 <td data-label="Tipo:" class="text-center {{ $dimLight }}">
 <span class="pill {{ $m->tipo_movimiento === 'ingreso' ? 'pill-done' : 'pill-egreso' }}">
 {{ $m->tipo_movimiento === 'ingreso' ? '📈 Ingreso' : '📉 Egreso' }}
 </span>
 </td>
 <td data-label="Pago:" class="text-center {{ $dimLight }}">
 <span class="pill {{ $m->tipo_pago === 'efectivo' ? 'pill-efectivo' : 'pill-banco' }}">
 {{ $m->tipo_pago === 'efectivo' ? '💵 Efectivo' : '🏦 Banco' }}
 </span>
 </td>
 <td data-label="Estado:" class="text-center">
 <span class="pill {{ $m->anulado ? 'pill-anulado' : 'pill-done' }}">
 {{ $m->anulado ? 'ANULADO' : 'ACTIVO' }}
 </span>
 </td>
 <td data-label="Monto:" class="text-right font-black text-lg {{ $m->tipo_movimiento === 'ingreso' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} {{ $dim }}">
  $ {{ number_format($m->monto, 0, ',', '.') }}
   @if($m->effective_monto_total > 0)
       @if($m->saldo_pendiente > 0)
           <div class="text-[10px] text-orange-600 dark:text-orange-400 font-bold uppercase mt-1">
               Saldo: $ {{ number_format($m->saldo_pendiente, 0, ',', '.') }} <span class="text-gray-400 font-normal">(Total: $ {{ number_format($m->effective_monto_total, 0, ',', '.') }})</span>
           </div>
       @elseif($m->effective_monto_total > $m->monto || $m->parent_id)
           <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold uppercase mt-1">
               ✅ Pagado ($ {{ number_format($m->effective_monto_total, 0, ',', '.') }})
           </div>
       @endif
   @endif
 </td>
<td data-label="Acciones:" class="text-center w-28">
  <div class="actions-grid">
  <a href="{{ route('caja.show', $m->id) }}" class="btn-ghost btn-action-view w-8 h-8 flex items-center justify-center p-0 text-xs text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/10" title="Ver detalle" aria-label="Ver detalle">👁️</a>
  <a href="{{ route('caja.print', $m->id) }}" target="_blank" rel="noopener noreferrer" class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs text-blue-600 dark:text-blue-400 hover:bg-blue-500/10" title="Imprimir" aria-label="Imprimir">🖨️</a>
  @if($m->factura_id)
  <a href="{{ route('inventario.facturas.show', $m->factura_id) }}" class="btn-ghost btn-action-view w-8 h-8 flex items-center justify-center p-0 text-xs text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/10" title="Ver Factura {{ $m->factura?->numero_factura ?? '' }}" aria-label="Ver Factura {{ $m->factura?->numero_factura ?? '' }}">📄</a>
  @endif
  @if(!auth()->user()->isInvitado())
  @if(!$m->anulado && $m->estado !== 'anulado')
  <a href="{{ route('caja.edit', $m->id) }}" class="btn-ghost btn-action-edit w-8 h-8 flex items-center justify-center p-0 text-xs text-yellow-600 dark:text-yellow-400" title="Editar" aria-label="Editar">✏️</a>
  @endif

  <button type="button" onclick="openAnularModal('{{ route('caja.anular', $m->id) }}', {{ $m->anulado ? 'true' : 'false' }})" class="btn-ghost {{ $m->anulado ? 'btn-action-reactivar text-emerald-600 dark:text-emerald-400' : 'btn-action-anular text-red-600 dark:text-red-400' }} w-8 h-8 flex items-center justify-center p-0 text-xs" title="{{ $m->anulado ? 'Reactivar movimiento' : 'Anular movimiento' }}" aria-label="{{ $m->anulado ? 'Reactivar movimiento' : 'Anular movimiento' }}">
  {{ $m->anulado ? '✅' : '🚫' }}
  </button>
  @endif </div>
  </td>
 </tr>
 @empty
 <tr>
 <td colspan="9" class="p-16 text-center">
 <div class="flex flex-col items-center justify-center gap-3">
 <div class="text-6xl drop-shadow-md mb-2">💸</div>
 <h3 class="text-xl font-black text-slate-800 dark:text-white">Caja vacía</h3>
 <p class="text-gray-500 font-medium max-w-sm">No hay movimientos registrados en este período de tiempo.</p>
 </div>
 </td>
 </tr>
 @endforelse
 </tbody>
 </table>
 </div>

  @if($movimientos->hasPages())
  <div class="mt-5 flex justify-end">
  {{ $movimientos->appends(request()->query())->links() }}
  </div>
  @endif
 </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if(typeof filterTable === 'function') {
            filterTable('search-caja', 'tabla-caja');
        }
    });
    document.addEventListener('keydown', e => { 
        if (e.key === 'Escape') {
            closeAnularModal();
        }
    });
</script>
@endsection
