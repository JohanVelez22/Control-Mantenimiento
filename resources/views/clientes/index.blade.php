@extends('layouts.app')

@section('content')

<div class="glass-card p-6">
 <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
 <div>
 <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-2">
 <span class="text-3xl">👤</span> Clientes
 </h1>
 <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">Gestiona el directorio de tus clientes corporativos y personales</p>
 </div>
 <div class="flex flex-wrap items-center gap-2">
  <div class="relative">
  <span class="absolute z-10 left-3 top-1/2 transform -translate-y-1/2 text-sm select-none pointer-events-none">🔍</span>
  <input type="text" id="search-clientes" aria-label="Buscar clientes" placeholder="Buscar cliente (Enter: buscar en todo)" class="glass-input pl-9 w-48 sm:w-64">
  </div>
 @if(!auth()->user()->isInvitado())
 <a href="{{ route('clientes.create') }}" class="btn-primary">➕ Nuevo Cliente</a>
 @endif
 </div>
 </div>

 <div class="overflow-x-auto pb-2">
 <table id="tabla-clientes" class="ts-table responsive-table w-full">
 <thead>
 <tr>
 <th class="w-16 text-center">ID</th>
 <th class="text-center">Tipo</th>
 <th>Nombre</th>
 <th>Identificación</th>
 <th>Móvil</th>
 <th>Email</th>
 <th>Dirección</th>
 <th class="text-center">Estado</th>
 <th class="text-center w-28">Acciones</th>
 </tr>
 </thead>
 <tbody>
 @forelse($clientes as $cliente)
 @php $dim = !$cliente->active ? 'opacity-60 grayscale' : ''; @endphp
 <tr id="cliente-{{ $cliente->id }}" class="scroll-mt-[6.5rem]">
 <td class="text-center font-bold text-slate-800 dark:text-white {{ $dim }}">{{ $cliente->id }}</td>
 <td class="text-center {{ $dim }}">
   @if($cliente->tipo_cliente === 'tecnico')
     <span class="pill bg-orange-500/10 text-orange-600 dark:text-orange-400 border border-orange-500/20">Técnico</span>
   @else
     <span class="pill bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">Normal</span>
   @endif
 </td>
 <td class="font-bold text-slate-800 dark:text-white {{ $dim }}">{{ $cliente->nombre }}</td>
 <td class="text-gray-600 dark:text-gray-300 {{ $dim }}">{{ $cliente->identificacion }}</td>
 <td class="{{ $dim }}">
    <x-whatsapp-link :telefono="$cliente->movil" />
  </td>
 <td class="{{ $dim }}">{{ $cliente->email ?? '-' }}</td>
 <td class="{{ $dim }}">{{ $cliente->direccion ?? '-' }}</td>
 <td class="text-center">
 <span class="pill {{ $cliente->active ? 'pill-done' : 'pill-anulado' }}">
 {{ $cliente->active ? 'Activo' : 'Inactivo' }}
 </span>
 </td>
<td data-label="Acciones:" class="text-center w-28 {{ $dim }}">
  <div class="actions-grid">
    @if(!auth()->user()->isInvitado())
    @if($cliente->active)
    <a href="{{ route('clientes.edit', $cliente->id) }}" class="btn-ghost btn-action-edit w-8 h-8 flex items-center justify-center p-0 text-xs text-yellow-600 dark:text-yellow-400" title="Editar" aria-label="Editar">✏️</a>
    @endif
    <button type="button" onclick="openAnularModal('{{ route('clientes.anular', $cliente->id) }}', {{ !$cliente->active ? 'true' : 'false' }})" class="btn-ghost {{ $cliente->active ? 'btn-action-anular text-red-600 dark:text-red-400' : 'btn-action-reactivar text-emerald-600 dark:text-emerald-400' }} w-8 h-8 flex items-center justify-center p-0 text-xs" title="{{ $cliente->active ? 'Anular Cliente' : 'Reactivar Cliente' }}" aria-label="{{ $cliente->active ? 'Anular Cliente' : 'Reactivar Cliente' }}">
      {{ $cliente->active ? '🚫' : '✅' }}
    </button>
    @else
    <span class="text-gray-400 text-sm">👁️ Lectura</span>
    @endif
  </div>
</td>
 </tr>
 @empty
 <tr>
 <td colspan="9" class="p-16 text-center">
 <div class="flex flex-col items-center gap-3">
 <div class="text-6xl drop-shadow-md mb-2">👤</div>
 <h3 class="text-xl font-black text-slate-800 dark:text-white">Sin clientes registrados</h3>
 <p class="text-gray-500 font-medium max-w-sm mb-4">Registra a tu primer cliente para comenzar a gestionar sus equipos y mantenimientos.</p>
 @if(!auth()->user()->isInvitado())
 <a href="{{ route('clientes.create') }}" class="btn-primary">➕ Registrar Primer Cliente</a>
 @endif
 </div>
 </td>
 </tr>
 @endforelse
 </tbody>
 </table>
 </div>
  @if($clientes->hasPages())
  <div class="mt-5 flex justify-end">
  {{ $clientes->appends(request()->query())->links() }}
  </div>
  @endif
</div>
<script>document.addEventListener('DOMContentLoaded', () => filterTable('search-clientes', 'tabla-clientes'));</script>
@endsection
