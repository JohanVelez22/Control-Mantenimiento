@extends('layouts.app')
@section('content')

<div class="glass-card p-6">

  <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
  <div>
  <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-2">
  <span class="text-3xl">⚡</span> Registros de Electrónica
  </h1>
  <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">Gestiona las reparaciones de electrónica de consumo</p>
  </div>
  <div class="flex flex-wrap items-center gap-3">
   <div class="relative">
   <span class="absolute z-10 left-3 top-1/2 transform -translate-y-1/2 text-sm select-none pointer-events-none">🔍</span>
   <input type="text" id="search-electronicas" aria-label="Buscar registros de electrónica" placeholder="Buscar cliente, dispositivo (Enter: buscar en todo)" class="glass-input pl-9 w-48 sm:w-64">
   </div>
  @if(!auth()->user()->isInvitado())
  <a href="{{ route('electronicas.create') }}" class="btn-primary text-sm">
  ➕ Nuevo Registro
  </a>
  @endif
  </div>
  </div>

  <div class="overflow-x-auto pb-2">
  <table id="tabla-electronicas" class="ts-table table-electronica table-dense responsive-table w-full">
  <thead>
  <tr>
  <th class="col-orden text-center">Orden</th>
  <th class="text-center">Equipo</th>
  <th class="text-center">Cliente / Prov.</th>
  <th class="text-center">Técnico</th>
  <th class="text-center">Tipo/Rep</th>
  <th class="col-observacion text-center">Observación</th>
  <th class="text-center">Costo</th>
  <th class="text-center">Progreso</th>
  <th class="text-center">Estado</th>
  <th class="text-center w-20">Entrada</th>
  <th class="text-center w-20">Salida</th>
  <th class="col-acciones text-center">Acciones</th>
  </tr>
  </thead>
  <tbody>
  @forelse($electronicas as $e)
  @php 
    $dim = $e->anulado ? 'opacity-60 grayscale text-gray-400 dark:text-gray-500' : '';
    $dimLight = $e->anulado ? 'opacity-60' : '';
  @endphp
  <tr id="electronica-{{ $e->id }}" class="scroll-mt-[6.5rem]">
  <td data-label="Orden:" class="col-orden font-bold text-center whitespace-nowrap {{ $dim }}">
  <a href="#electronica-{{ $e->id }}" class="text-purple-600 dark:text-purple-400 hover:text-purple-800 dark:hover:text-purple-300 hover:underline transition-colors">
  {{ $e->id_orden }}
  </a>
  </td>
  
  <td data-label="Equipo:" class="{{ $dim }}">
  <a href="{{ route('equipos.index') }}#equipo-{{ $e->equipo_id }}" class="group block" title="Ver en tabla de equipos" aria-label="Ver en tabla de equipos">
  <div class="font-bold text-slate-800 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors leading-tight">
  {{ $e->equipo->nombre ?? '-' }}
  </div>
  <div class="text-[10px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
  {{ $e->equipo->marca ?? '' }} {{ $e->equipo->modelo ?? '' }}
  </div>
  <div class="text-[10px] font-semibold text-gray-500 tracking-wider uppercase">
  SN: {{ $e->equipo->serie ?? 'N/A' }}
  </div>
  </a>
  </td>
  
  <td data-label="Propietario:" class="{{ $dim }}">
  @if($e->equipo?->proveedor)
  <a href="{{ route('proveedores.index') }}#proveedor-{{ $e->equipo->proveedor_id }}" class="group block" title="Ver en tabla de proveedores" aria-label="Ver en tabla de proveedores">
  <div class="font-bold text-slate-800 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors leading-tight">
  🏢 {{ $e->equipo->proveedor->nombre_razon_social }}
  </div>
  <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
  {{ $e->equipo->proveedor->identificacion ?? '-' }}
  </div>
  </a>
  @elseif($e->equipo?->cliente)
  <a href="{{ route('clientes.index') }}#cliente-{{ $e->equipo->cliente_id }}" class="group block" title="Ver en tabla de clientes" aria-label="Ver en tabla de clientes">
  <div class="font-bold text-slate-800 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors leading-tight">
  👤 {{ $e->equipo->cliente->nombre }}
  </div>
  <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
  {{ $e->equipo->cliente->identificacion ?? '-' }}
  </div>
  </a>
  @else
  <span class="font-bold text-slate-800 dark:text-white">-</span>
  @endif
  </td>
  
  <td data-label="Técnico:" class="text-center {{ $dim }}">
  <span class="font-medium text-slate-700 dark:text-slate-300">{{ $e->tecnico->nombre ?? 'N/A' }}</span>
  </td>
  
  <td data-label="Tipo:" class="text-center {{ $dimLight }}">
  <span class="pill {{ $e->tipo === 'correctivo' ? 'pill-correctivo' : 'pill-preventivo' }} {{ $e->anulado ? 'opacity-70' : '' }}">
  {{ ucfirst($e->tipo) }}
  </span>
  <div class="text-[10px] font-semibold text-gray-500 uppercase tracking-widest mt-1">{{ $e->reparacion ?? 'hardware' }}</div>
  </td>
  
  <td data-label="Observación:" class="col-observacion {{ $dim }}">
  <p class="text-xs text-gray-600 dark:text-gray-400 whitespace-normal break-words leading-relaxed font-medium" title="{{ $e->descripcion_problema }}">
  {{ $e->descripcion_problema }}
  </p>
  </td>
 
  <td data-label="Costo:" class="text-right font-black {{ $dim }}">
    <div class="text-slate-800 dark:text-white font-bold">$ {{ number_format($e->costo, 0, ',', '.') }}</div>
    @if($e->total_abonado > 0 && $e->saldo_pendiente > 0)
      <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400 mt-0.5" title="Monto abonado">
        Abono: $ {{ number_format($e->total_abonado, 0, ',', '.') }}
      </div>
      <div class="text-[10px] font-bold text-red-600 dark:text-red-400" title="Saldo pendiente por cobrar">
        Falta: $ {{ number_format($e->saldo_pendiente, 0, ',', '.') }}
      </div>
    @elseif($e->total_abonado > 0 && $e->saldo_pendiente <= 0)
      <div class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
        Pagado ✅
      </div>
    @elseif($e->costo > 0 && $e->total_abonado == 0)
      <div class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 mt-0.5">
        Sin abonos
      </div>
    @endif
  </td>
  
  <td data-label="Estado:" class="text-center {{ $dimLight }}">
  @php
  $estadoIcon = '⏳';
  if($e->estado === 'terminado') $estadoIcon = '✅';
  @endphp
  <span class="pill {{ $e->estado === 'terminado' ? 'pill-done' : 'pill-pending' }} {{ $e->anulado ? 'opacity-70' : '' }}">
  {{ $estadoIcon }} {{ ucfirst($e->estado) }}
  </span>
  </td>
  
  <td data-label="Estado:" class="text-center">
  <span class="pill {{ $e->anulado ? 'pill-anulado' : 'pill-done' }}">
  {{ $e->anulado ? 'ANULADO' : 'ACTIVO' }}
  </span>
  </td>
  
  <td data-label="Entrada:" class="text-center text-slate-800 dark:text-slate-200 {{ $dim }}">
  {{ \Carbon\Carbon::parse($e->fecha_entrada)->format('d/m/Y') }}
  @php 
  $fechaEntrada = \Carbon\Carbon::parse($e->fecha_entrada)->startOfDay();
  $fechaFin = $e->fecha_salida ? \Carbon\Carbon::parse($e->fecha_salida)->startOfDay() : \Carbon\Carbon::now()->startOfDay();
  $dias = $fechaEntrada->diffInDays($fechaFin);
  @endphp
  <div class="mt-1 text-xs font-bold {{ $dias > 14 ? 'text-red-600 dark:text-red-400' : ($dias > 7 ? 'text-yellow-600 dark:text-yellow-400' : 'text-gray-500 dark:text-gray-400') }}">
  ({{ $dias }} d)
  </div>
  </td>
  
  <td data-label="Salida:" class="text-center {{ $e->fecha_salida ? 'text-slate-800 dark:text-white' : 'text-gray-400 italic' }} {{ $dim }}">
  {{ $e->fecha_salida ? \Carbon\Carbon::parse($e->fecha_salida)->format('d/m/Y') : '-' }}
  </td>
  
<td data-label="Acciones:" class="col-acciones text-center {{ $dim }}">
  <div class="actions-grid">
  <a href="{{ route('electronicas.show', $e->id) }}" class="btn-ghost btn-action-view w-8 h-8 flex items-center justify-center p-0 text-xs text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/10" title="Ver detalle" aria-label="Ver detalle">👁️</a>
  
  @if($e->estado === 'terminado' && $e->fecha_salida)
  <a href="{{ route('electronicas.factura', $e->id) }}" target="_blank" rel="noopener noreferrer" class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs text-blue-600 dark:text-blue-400 hover:bg-blue-500/10" title="Imprimir Factura" aria-label="Imprimir Factura">🖨️</a>
  @elseif($e->estado === 'terminado')
  <span class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs opacity-50 cursor-not-allowed" title="Requiere fecha de salida para facturar">🖨️</span>
  @endif
  
  @if(!auth()->user()->isInvitado())
  @if(!$e->anulado)
  <a href="{{ route('electronicas.edit', $e->id) }}" class="btn-ghost btn-action-edit w-8 h-8 flex items-center justify-center p-0 text-xs text-yellow-600 dark:text-yellow-400" title="Editar" aria-label="Editar">✏️</a>
  @endif
  
  <button type="button" onclick="openAnularModal('{{ route('electronicas.anular', $e->id) }}', {{ $e->anulado ? 'true' : 'false' }})" class="btn-ghost {{ $e->anulado ? 'btn-action-reactivar text-emerald-600 dark:text-emerald-400' : 'btn-action-anular text-red-600 dark:text-red-400' }} w-8 h-8 flex items-center justify-center p-0 text-xs" title="{{ $e->anulado ? 'Reactivar orden' : 'Anular orden' }}" aria-label="{{ $e->anulado ? 'Reactivar orden' : 'Anular orden' }}">
  {{ $e->anulado ? '✅' : '🚫' }}
  </button>
  @else
  <span class="text-xs text-gray-400 font-medium">👁️ Lectura</span>
  @endif
  </div>
  </td>
  </tr>
  @empty
  <tr>
  <td colspan="12" class="p-16 text-center">
  <div class="flex flex-col items-center justify-center gap-3">
  <div class="text-6xl drop-shadow-md mb-2">⚡</div>
  <h3 class="text-xl font-black text-slate-800 dark:text-white">Sin registros de electrónica</h3>
  <p class="text-gray-500 font-medium max-w-sm mb-4">Registra la primera reparación electrónica para iniciar el control.</p>
  @if(!auth()->user()->isInvitado())
  <a href="{{ route('electronicas.create') }}" class="btn-primary ">
  ➕ Nuevo Registro
  </a>
  @endif
  </div>
  </td>
  </tr>
  @endforelse
  </tbody>
  </table>
  </div>

  @if($electronicas->hasPages())
  <div class="mt-5 flex justify-end">
  {{ $electronicas->appends(request()->query())->links() }}
  </div>
  @endif
</div>
<script>
  document.addEventListener('DOMContentLoaded', () => {
  if(typeof filterTable === 'function') {
  filterTable('search-electronicas', 'tabla-electronicas');
  }
  });
</script>
@endsection
