@extends('layouts.app')

@section('content')
<div class="glass-card p-6">
    <div class="flex flex-wrap justify-between items-center gap-4 mb-6 relative z-10">
        <div>
            <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-2">
                <span class="text-3xl">📝</span> Cotizaciones
            </h1>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">
                Gestiona presupuestos para clientes sin afectar caja ni stock.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="relative">
                <span class="absolute z-10 left-3 top-1/2 transform -translate-y-1/2 text-sm select-none pointer-events-none">🔍</span>
                <input type="text" id="search-cotizaciones" aria-label="Buscar cotizaciones" placeholder="Buscar cotización (Enter: buscar en todo)" class="glass-input pl-9 w-48 sm:w-64">
            </div>
            @if(!auth()->user()->isInvitado())
            <a href="{{ route('cotizaciones.create') }}" class="btn-primary whitespace-nowrap">
                ➕ Nueva Cotización
            </a>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto pb-2">
        <table id="tabla-cotizaciones" class="ts-table responsive-table w-full">
            <thead>
                <tr class="text-slate-700 dark:text-slate-200 font-semibold">
                    <th class="w-24 text-left px-4 py-3">Código</th>
                    <th class="text-left px-4 py-3">Tipo</th>
                    <th class="w-[20%] text-left px-4 py-3">Descripción</th>
                    <th class="text-left px-4 py-3">Destinatario</th>
                    <th class="w-32 text-center px-4 py-3">Fecha</th>
                    <th class="w-32 text-center px-4 py-3">Validez</th>
                    <th class="w-32 text-right px-4 py-3">Total</th>
                    <th class="w-32 text-center px-4 py-3">Estado</th>
                    <th class="w-28 text-center px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cotizaciones as $cot)
                @php
                    $primerItem = $cot->items->first();
                    $tipoStr = $primerItem ? ($primerItem->tipo === 'stock' ? 'Producto' : 'Servicio') : '-';
                    if ($cot->items->count() > 1) {
                        $tipoStr .= ' (Mixto)';
                    }
                    $descStr = $primerItem ? $primerItem->descripcion : '-';
                    if ($cot->items->count() > 1) {
                        $descStr .= ' (+' . ($cot->items->count() - 1) . ' más)';
                    }
                    $dim = $cot->anulado ? 'opacity-60 grayscale' : '';
                @endphp
                <tr id="cotizacion-{{ $cot->id }}" class="scroll-mt-[6.5rem] {{ $dim }}">
                    <td data-label="Código" class="font-bold text-slate-600 dark:text-slate-300">{{ $cot->codigo }}</td>
                    <td data-label="Tipo" class="font-bold text-indigo-600 dark:text-indigo-400 text-sm whitespace-nowrap">{{ $tipoStr }}</td>
                    <td data-label="Descripción" class="text-gray-600 dark:text-gray-300 text-xs font-medium max-w-[200px] truncate" title="{{ $descStr }}">{{ $descStr }}</td>
                    <td data-label="Destinatario">
                        @if($cot->proveedor)
                            <a href="{{ route('proveedores.index') }}#proveedor-{{ $cot->proveedor_id }}" class="group block" title="Ver en tabla de proveedores" aria-label="Ver en tabla de proveedores">
                                <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
                                    🏢 {{ $cot->proveedor->nombre_razon_social }}
                                </div>
                                <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
                                    {{ $cot->proveedor->identificacion ?? '-' }}
                                </div>
                            </a>
                        @elseif($cot->cliente)
                            <a href="{{ route('clientes.index') }}#cliente-{{ $cot->cliente_id }}" class="group block" title="Ver en tabla de clientes" aria-label="Ver en tabla de clientes">
                                <div class="font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight">
                                    👤 {{ $cot->cliente->nombre }}
                                </div>
                                <div class="text-[11px] font-semibold text-gray-500 tracking-wider uppercase mt-0.5">
                                    {{ $cot->cliente->identificacion ?? '-' }}
                                </div>
                            </a>
                        @else
                            <span class="font-bold text-slate-800 dark:text-white">-</span>
                        @endif
                    </td>
                    <td data-label="Fecha" class="text-center font-medium">{{ \Carbon\Carbon::parse($cot->fecha)->format('d/m/Y') }}</td>
                    <td data-label="Validez" class="text-center font-medium">{{ $cot->validez_dias }} días</td>
                    <td data-label="Total" class="text-right font-bold text-slate-800 dark:text-white">$ {{ number_format($cot->total, 0, '', '.') }}</td>
                    <td data-label="Estado" class="text-center">
                        <span class="pill {{ $cot->anulado ? 'pill-anulado' : ($cot->estado === 'aprobada' ? 'pill-done' : ($cot->estado === 'rechazada' ? 'pill-anulado' : 'pill-pending')) }}">
                            @if($cot->anulado)
                                🚫 Anulada
                            @elseif($cot->estado === 'aprobada')
                                ✅ Aprobada
                            @elseif($cot->estado === 'rechazada')
                                ❌ Rechazada
                            @elseif($cot->estado === 'pendiente')
                                ⏳ Pendiente
                            @else
                                {{ ucfirst($cot->estado) }}
                            @endif
                        </span>
                    </td>
                    <td data-label="Acciones" class="text-center w-28">
                        <div class="actions-grid">
                            <a href="{{ route('cotizaciones.show', $cot) }}" class="btn-ghost btn-action-view w-8 h-8 flex items-center justify-center p-0 text-xs text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/10" title="Ver detalle" aria-label="Ver detalle">👁️</a>
                            
                            @if($cot->estado === 'aprobada')
                                <a href="{{ route('cotizaciones.pdf', $cot) }}" target="_blank" rel="noopener noreferrer" class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs text-blue-600 dark:text-blue-400 hover:bg-blue-500/10" title="Imprimir PDF" aria-label="Imprimir PDF">🖨️</a>
                                @if($cot->factura_creada)
                                    <a href="{{ route('inventario.facturas.show', $cot->factura_creada->id) }}" class="btn-ghost btn-action-view w-8 h-8 flex items-center justify-center p-0 text-xs text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/10" title="Ver movimiento: {{ $cot->factura_creada->numero_factura }}" aria-label="Ver movimiento: {{ $cot->factura_creada->numero_factura }}">
                                        {{ $cot->factura_creada->tipo_movimiento === 'compra' ? '📦' : '🛒' }}
                                    </a>
                                @endif
                            @else
                                <span class="btn-ghost btn-action-print w-8 h-8 flex items-center justify-center p-0 text-xs opacity-40 cursor-not-allowed" title="Requiere estar aprobada para imprimir PDF">🖨️</span>
                            @endif

                            @if(!auth()->user()->isInvitado())
                                @if($cot->estado === 'pendiente' && !$cot->anulado)
                                    <a href="{{ route('cotizaciones.edit', $cot) }}" class="btn-ghost btn-action-edit w-8 h-8 flex items-center justify-center p-0 text-xs text-yellow-600 dark:text-yellow-400" title="Editar" aria-label="Editar">✏️</a>
                                @endif

                                <button type="button" onclick="openAnularModal('{{ route('cotizaciones.anular', $cot) }}', {{ $cot->anulado ? 'true' : 'false' }})" class="btn-ghost {{ $cot->anulado ? 'btn-action-reactivar text-emerald-600 dark:text-emerald-400' : 'btn-action-anular text-red-600 dark:text-red-400' }} w-8 h-8 flex items-center justify-center p-0 text-xs" title="{{ $cot->anulado ? 'Reactivar cotización' : 'Anular cotización' }}" aria-label="{{ $cot->anulado ? 'Reactivar cotización' : 'Anular cotización' }}">
                                    {{ $cot->anulado ? '✅' : '🚫' }}
                                </button>
                            @else
                                <span class="text-xs text-gray-400 font-medium">👁️ Lectura</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="p-16 text-center">
                        <div class="flex flex-col items-center justify-center gap-3">
                            <div class="text-6xl drop-shadow-md mb-2">📝</div>
                            <h3 class="text-xl font-black text-slate-800 dark:text-white">Sin cotizaciones aún</h3>
                            <p class="text-gray-500 font-medium max-w-sm mb-4">Las cotizaciones registradas aparecerán aquí.</p>
                            @if(!auth()->user()->isInvitado())
                            <a href="{{ route('cotizaciones.create') }}" class="btn-primary">
                                ➕ Nueva Cotización
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($cotizaciones->hasPages())
    <div class="mt-5 flex justify-end">
        {{ $cotizaciones->appends(request()->query())->links() }}
    </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if(typeof filterTable === 'function') {
            filterTable('search-cotizaciones', 'tabla-cotizaciones');
        }
    });
</script>
@endsection
