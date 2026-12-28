@extends('layouts.app')
@section('content')

<div class="glass-card p-6">
  <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
  <div>
  <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-2">
  <span class="text-3xl">🔧</span> Órdenes de Mantenimiento
  </h1>
  <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">Gestiona los mantenimientos de equipos de los clientes</p>
  </div>
  <div class="flex flex-wrap items-center gap-3">
  <div class="relative">
  <span class="absolute z-10 left-3 top-1/2 transform -translate-y-1/2 text-sm select-none pointer-events-none">🔍</span>
  <input type="text" id="search-mantenimientos" aria-label="Buscar órdenes de mantenimiento" placeholder="Buscar orden (Enter: buscar en todo)" class="glass-input pl-9 w-48 sm:w-64 text-sm">
  </div>
  @if(!auth()->user()->isInvitado())
  <a href="{{ route('mantenimientos.create') }}" class="btn-primary text-sm">
  ➕ Nueva Orden
  </a>
  @endif
  </div>
  </div>

  <div class="overflow-x-auto pb-2">
  <table id="tabla-mantenimientos" class="ts-table table-dense responsive-table w-full">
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
  @forelse($mantenimientos as $m)
  @php 
    $dim = $m->anulado ? 'opacity-60 grayscale text-gray-400 dark:text-gray-500' : '';
    $dimLight = $m->anulado ? 'opacity-60' : '';
  @endphp
  <tr id="mantenimiento-{{ $m->id }}" class="scroll-mt-[6.5rem]">
  <td data-label="Orden:" class="col-orden font-bold text-center whitespace-nowrap {{ $dim }}">
  <a href="#mantenimiento-{{ $m->id }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:underline transition-colors">
  {{ $m->id_orden }}
  </a>
  </td>
  
  <td data-label="Equipo:" class="{{ $dim }}">
  <a href="{{ route('equipos.index') }}#equipo-{{ $m->equipo_id }}" class="group block" title="Ver en tabla de equipos" aria-label="Ver en tabla de equipos">
  <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
  {{ $m->equipo->nombre ?? 'Equipo' }}
  </div>
  <div class="text-[10px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
  {{ $m->equipo->marca ?? '' }} {{ $m->equipo->modelo ?? '' }}
  </div>
  <div class="text-[10px] font-semibold text-gray-500 tracking-wider uppercase">
  SN: {{ $m->equipo->serie ?? 'N/A' }}
  </div>
  </a>
  </td>
  
  <td class="{{ $dim }}">
  @if($m->equipo?->proveedor)
  <a href="{{ route('proveedores.index') }}#proveedor-{{ $m->equipo->proveedor_id }}" class="group block" title="Ver en tabla de proveedores" aria-label="Ver en tabla de proveedores">
  <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
  🏢 {{ $m->equipo->proveedor->nombre_razon_social }}
  </div>
  <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
  {{ $m->equipo->proveedor->identificacion ?? '-' }}
  </div>
  </a>
  @elseif($m->equipo?->cliente)
  <a href="{{ route('clientes.index') }}#cliente-{{ $m->equipo->cliente_id }}" class="group block" title="Ver en tabla de clientes" aria-label="Ver en tabla de clientes">
  <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
  👤 {{ $m->equipo->cliente->nombre }}
  </div>
  <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
  {{ $m->equipo->cliente->identificacion ?? '-' }}
  </div>
  </a>
  @else
  <span class="font-bold text-slate-800 dark:text-white">-</span>
  @endif
  </td>
  
  <td class="text-center font-medium text-sm {{ $dim }}">{{ $m->tecnico->nombre ?? '-' }}</td>
  
  <td class="text-center {{ $dimLight }}">
  <span class="pill {{ $m->tipo === 'correctivo' ? 'pill-correctivo' : 'pill-preventivo' }} {{ $m->anulado ? 'opacity-70' : '' }}">
  {{ ucfirst($m->tipo) }}
  </span>
  <div class="text-[10px] font-semibold text-gray-500 uppercase tracking-widest mt-1">{{ $m->reparacion }}</div>
  </td>
  
  <td class="col-observacion {{ $dim }}">
  <p class="text-xs text-gray-600 dark:text-gray-400 whitespace-normal break-words leading-relaxed font-medium" title="{{ $m->descripcion }}">
  {{ $m->descripcion ?? '-' }}
  </p>
  </td>
  
  <td data-label="Costo:" class="text-right font-black {{ $dim }}">
    <div class="text-slate-800 dark:text-white font-bold">$ {{ number_format($m->costo, 0, ',', '.') }}</div>
    @if($m->total_abonado > 0 && $m->saldo_pendiente > 0)
      <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400 mt-0.5" title="Monto abonado">
        Abono: $ {{ number_format($m->total_abonado, 0, ',', '.') }}
      </div>
      <div class="text-[10px] font-bold text-red-600 dark:text-red-400" title="Saldo pendiente por cobrar">
        Falta: $ {{ number_format($m->saldo_pendiente, 0, ',', '.') }}
      </div>
    @elseif($m->total_abonado > 0 && $m->saldo_pendiente <= 0)
      <div class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
        Pagado ✅
      </div>
    @elseif($m->costo > 0 && $m->total_abonado == 0)
      <div class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 mt-0.5">
        Sin abonos
      </div>
    @endif
  </td>
  
  <td class="text-center {{ $dimLight }}">
  @php
  $estadoIcon = '⏳';
  if(in_array($m->estado, ['terminado', 'entregado'])) $estadoIcon = '✅';
  elseif($m->estado === 'en_proceso') $estadoIcon = '⚙️';
  elseif($m->estado === 'reparado') $estadoIcon = '🔧';
  @endphp
  <span class="pill {{ in_array($m->estado, ['terminado', 'entregado']) ? 'pill-done' : 'pill-pending' }} {{ $m->anulado ? 'opacity-70' : '' }}">
  {{ $estadoIcon }} {{ ucfirst($m->estado) }}
  </span>
  </td>
  
  <td class="text-center">
  <span class="pill {{ $m->anulado ? 'pill-anulado' : 'pill-done' }}">
  {{ $m->anulado ? 'ANULADO' : 'ACTIVO' }}
  </span>
  </td>
  
  <td class="text-center text-slate-800 dark:text-slate-200 {{ $dim }}">
  {{ \Carbon\Carbon::parse($m->fecha_entrada)->format('d/m/Y') }}
  @php 
  $fechaEntrada = \Carbon\Carbon::parse($m->fecha_entrada)->startOfDay();
  $fechaFin = $m->fecha_salida ? \Carbon\Carbon::parse($m->fecha_salida)->startOfDay() : \Carbon\Carbon::now()->startOfDay();
  $dias = $fechaEntrada->diffInDays($fechaFin);
  @endphp
  <div class="mt-1 text-xs font-bold {{ $dias > 14 ? 'text-red-600 dark:text-red-400' : ($dias > 7 ? 'text-yellow-600 dark:text-yellow-400' : 'text-gray-500 dark:text-gray-400') }}">
  ({{ $dias }} d)
  </div>
  </td>
  
  <td class="text-center {{ $m->fecha_salida ? 'text-slate-800 dark:text-white' : 'text-gray-400 italic' }} {{ $dim }}">
  {{ $m->fecha_salida ? \Carbon\Carbon::parse($m->fecha_salida)->format('d/m/Y') : '-' }}
  </td>
  
<td data-label="Acciones:" class="col-acciones text-center {{ $dim }}">
  <div class="actions-grid">
  <a href="{{ route('mantenimientos.show', $m->id) }}" class="btn-ghost btn-action-view w-8 h-8 flex items-center justify-center p-0 text-xs text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/10" title="Ver detalle" aria-label="Ver detalle">👁️</a>
  
  @if($m->estado === 'terminado' && $m->fecha_salida)
   <a href="{{ route('mantenimientos.factura', $m->id) }}" target="_blank" rel="noopener noreferrer" class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs text-blue-600 dark:text-blue-400 hover:bg-blue-500/10" title="Imprimir Factura" aria-label="Imprimir Factura">🖨️</a>
  @elseif($m->estado === 'terminado')
  <span class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs opacity-50 cursor-not-allowed" title="Requiere fecha de salida para facturar">🖨️</span>
  @endif

  @if(!auth()->user()->isInvitado())
  @if(!$m->anulado)
  <a href="{{ route('mantenimientos.edit', $m->id) }}" class="btn-ghost btn-action-edit w-8 h-8 flex items-center justify-center p-0 text-xs text-yellow-600 dark:text-yellow-400" title="Editar" aria-label="Editar">✏️</a>
  @endif

  <button type="button" onclick="openAnularModal('{{ route('mantenimientos.anular', $m->id) }}', {{ $m->anulado ? 'true' : 'false' }})" class="btn-ghost {{ $m->anulado ? 'btn-action-reactivar text-emerald-600 dark:text-emerald-400' : 'btn-action-anular text-red-600 dark:text-red-400' }} w-8 h-8 flex items-center justify-center p-0 text-xs" title="{{ $m->anulado ? 'Reactivar orden' : 'Anular orden' }}" aria-label="{{ $m->anulado ? 'Reactivar orden' : 'Anular orden' }}">
  {{ $m->anulado ? '✅' : '🚫' }}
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
  <div class="text-6xl drop-shadow-md mb-2">🔧</div>
  <h3 class="text-xl font-black text-slate-800 dark:text-white">Sin mantenimientos registrados</h3>
  <p class="text-gray-500 font-medium max-w-sm mb-4">Registra la primera orden de mantenimiento de un equipo.</p>
  @if(!auth()->user()->isInvitado())
  <a href="{{ route('mantenimientos.create') }}" class="btn-primary">
  ➕ Crear Primera Orden
  </a>
  @endif
  </div>
  </td>
  </tr>
  @endforelse
  </tbody>
  </table>
  </div>
  @if($mantenimientos->hasPages())
  <div class="mt-5 flex justify-end">
  {{ $mantenimientos->appends(request()->query())->links() }}
  </div>
  @endif
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
  if(typeof filterTable === 'function') {
  filterTable('search-mantenimientos', 'tabla-mantenimientos');
  }
  });
</script>
@endsection
