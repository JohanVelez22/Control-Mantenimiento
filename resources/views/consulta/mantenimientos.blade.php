@extends('layouts.consulta')

@section('content')
<div class="w-full max-w-xl mx-auto">

    {{-- Título de Marca WolfCore System --}}
    <div class="flex justify-center mb-3">
        <div class="text-[length:clamp(15px,5vw,24px)] font-black tracking-wider sm:tracking-widest font-logo flex items-center justify-center gap-2 whitespace-nowrap max-w-full">
            <span class="text-[#2563EB] dark:text-[#3B82F6]">WOLFCORE</span>
            <span class="text-slate-800 dark:text-white">SYSTEM</span>
        </div>
    </div>

    {{-- Encabezado con insignia oficial de WolfCore System --}}
    <div class="text-center mb-3">
        <div class="inline-flex items-center justify-center w-20 h-20 mb-2 hover:scale-105 transition-transform duration-300">
            <img src="{{ asset('images/wolfcore.png') }}?v={{ filemtime(public_path('images/wolfcore.png')) }}" alt="WolfCore System" class="w-full h-full object-contain filter drop-shadow-[0_4px_10px_rgba(0,0,0,0.2)]">
        </div>
        <h1 class="text-xl font-black text-slate-800 dark:text-white">Consulta de Mantenimientos</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Ingresa la cédula del cliente y el número de orden (ej: ORD-001)</p>
    </div>

    <div class="glass-card p-6 md:p-8">

        @if(session('error'))
            <div class="mb-5 p-3 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
                {{ session('error') }}
            </div>
        @endif

        <form method="GET" action="{{ route('consulta.mantenimientos') }}" class="mb-8 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                        🪪 Cédula o NIT del Cliente <span class="text-red-500 font-bold">*</span>
                    </label>
                    <input type="text" name="identificacion" value="{{ $identificacion ?? '' }}" placeholder="Ej: 123456789" 
                           class="w-full glass-input py-3 text-base" required minlength="3" maxlength="30">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                        📋 Número de Orden <span class="text-red-500 font-bold">*</span>
                    </label>
                    <input type="text" name="id_orden" value="{{ $idOrden ?? '' }}" placeholder="Ej: ORD-001 o 1" 
                           class="w-full glass-input py-3 text-base" required minlength="1" maxlength="30">
                </div>
            </div>
            <button type="submit" class="btn-primary w-full py-3.5 justify-center text-center font-bold text-base shadow-md">🔍 Consultar Orden</button>
        </form>

        @if(($identificacion ?? false) && ($idOrden ?? false) && $mantenimientos->isEmpty())
            <div class="text-center py-12 text-gray-500 dark:text-gray-400">
                <div class="text-4xl mb-3">📭</div>
                <p class="font-medium">No se encontró ningún mantenimiento asociado a la cédula <strong>{{ $identificacion }}</strong> y orden <strong>{{ $idOrden }}</strong></p>
            </div>
        @elseif($mantenimientos->isNotEmpty())
            <div class="space-y-3">
                @foreach($mantenimientos as $m)
                    <a href="{{ route('mantenimientos.show', $m->id) }}" class="block p-4 glass-card hover:bg-white/50 dark:hover:bg-gray-800/50 transition-colors border-l-4 border-blue-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-slate-800 dark:text-white">{{ $m->id_orden }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                                    {{ $m->equipo->cliente->nombre_completo ?? 'Cliente desconocido' }} · 
                                    {{ $m->equipo->nombre ?? 'Equipo' }} · 
                                    {{ \Carbon\Carbon::parse($m->fecha_entrada)->format('d/m/Y') }}
                                </p>
                            </div>
                            <span class="pill {{ $m->estado === 'terminado' ? 'pill-done' : 'pill-pending' }}">{{ in_array($m->estado, ['terminado', 'entregado']) ? '✅' : '⏳' }} {{ ucfirst($m->estado) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection