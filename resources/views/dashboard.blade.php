@extends('layouts.app')

@section('content')
<h1 class="sr-only">Panel Principal — WolfCore System</h1>
<style>
@media print {
 .no-print, nav, aside, header, footer, form, button { display: none !important; }
 a:not(.no-print-link) { display: none !important; }
 .no-print-link { color: black !important; text-decoration: none !important; cursor: default !important; }
 body { background: white !important; color: black !important; margin: 1cm !important; padding: 0 !important; }
 .shadow, .rounded-lg { box-shadow: none !important; border: none !important; }
 table { width: 100% !important; border: 1px solid #000 !important; font-size: 8pt !important; border-collapse: collapse !important; }
 th, td { border: 1px solid #000 !important; padding: 4px !important; }
 h2 { text-align: center !important; font-size: 18pt !important; margin-bottom: 20px !important; }
}
</style>

<div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 mb-4">
  <div class="glass-card hover-glow glass-card-blue p-3.5 sm:p-4 flex flex-col justify-center items-center text-center relative overflow-hidden group min-w-0">
  <div class="text-[11px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-tight sm:tracking-widest mb-1 z-10 flex items-center justify-center gap-1 leading-tight"><span class="text-base sm:text-lg flex-shrink-0">💻</span> <span class="break-words">Equipos</span></div>
  <div class="text-2xl font-black text-slate-800 dark:text-white z-10">{{ $totalEquipos ?? 0 }}</div>
  </div>
  
  <div class="glass-card hover-glow glass-card-emerald p-3.5 sm:p-4 flex flex-col justify-center items-center text-center relative overflow-hidden group min-w-0">
  <div class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-tight sm:tracking-widest mb-1 z-10 flex items-center justify-center gap-1 leading-tight"><span class="text-base sm:text-lg flex-shrink-0">🔧</span> <span class="break-words">Órdenes</span></div>
  <div class="text-2xl font-black text-slate-800 dark:text-white z-10">{{ $totalMantenimientos ?? 0 }}</div>
  </div>
  
  <div class="glass-card hover-glow glass-card-amber p-3.5 sm:p-4 flex flex-col justify-center items-center text-center relative overflow-hidden group min-w-0">
  <div class="text-[11px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-tight sm:tracking-widest mb-1 z-10 flex items-center justify-center gap-1 leading-tight"><span class="text-base sm:text-lg flex-shrink-0">⏳</span> <span class="break-words">Mant. Pend.</span></div>
  <div class="text-2xl font-black text-slate-800 dark:text-white z-10">{{ $stats['pendientes'] ?? 0 }}</div>
  </div>
  
  <div class="glass-card hover-glow glass-card-purple p-3.5 sm:p-4 flex flex-col justify-center items-center text-center relative overflow-hidden group min-w-0">
  <div class="text-[11px] font-bold text-purple-600 dark:text-purple-400 uppercase tracking-tight sm:tracking-widest mb-1 z-10 flex items-center justify-center gap-1 leading-tight"><span class="text-base sm:text-lg flex-shrink-0">⚡</span> <span class="break-words">Elec. Pend.</span></div>
  <div class="text-2xl font-black text-slate-800 dark:text-white z-10">{{ $stats['electronica_pendientes'] ?? 0 }}</div>
  </div>

  <div class="glass-card hover-glow glass-card-red p-3.5 sm:p-4 flex flex-col justify-center items-center text-center relative overflow-hidden group min-w-0 col-span-2 sm:col-span-2 md:col-span-1 lg:col-span-1">
  <div class="text-[11px] font-bold text-red-600 dark:text-red-400 uppercase tracking-tight sm:tracking-widest mb-1 z-10 flex items-center justify-center gap-1 leading-tight"><span class="text-base sm:text-lg flex-shrink-0">📦</span> <span class="break-words" title="Productos en o por debajo de su stock mínimo (5 si no tienen uno propio)">Stock bajo</span></div>
  <div class="text-2xl font-black text-slate-800 dark:text-white z-10">{{ $stats['stock_bajo'] ?? 0 }}</div>
  </div>
</div>

<!-- Carrusel de Gráficos -->
<h3 class="text-lg font-bold mb-4 text-slate-800 dark:text-slate-100 flex items-center gap-2">
 <span class="text-xl leading-none shrink-0" aria-hidden="true">📆</span>
 Análisis Visual de Rendimiento
</h3>
<div class="mb-6 relative" id="carouselWrapper">
  <div class="mb-6 glass-card relative overflow-hidden group" id="statsCarouselContainer">
  
  <!-- Contenedor Deslizante -->
  <div class="flex" id="carouselTrack" style="width: 400%; transition: transform 0.7s cubic-bezier(0.25, 1, 0.5, 1) !important;">
 
 <!-- Slide 1: Gráfico de Barras (Tendencia 7 Días) -->
 <div class="w-1/4 px-6 md:px-8 pt-4 pb-6 flex flex-col bg-transparent" style="height: 420px;">
 <div class="flex justify-between items-center mb-10 px-4">
  <div>
  <h4 class="text-xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
   <span class="text-xl leading-none">📊</span> Crecimiento Semanal
  </h4>
  <p class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-0.5">Comparativa de ingresos de equipos vs órdenes creadas</p>
  </div>
  <span class="text-xs font-bold px-3 py-1.5 bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 rounded-xl shadow-sm">Últimos 7 Días</span>
  </div>
  <div class="w-full flex-grow relative pl-8 pr-14 pb-8 pt-8">
 <canvas id="barChart"></canvas>
 </div>
 </div>

 <!-- Slide 2: Gráfico Circular (Distribución de Órdenes) -->
 <div class="w-1/4 px-6 md:px-8 pt-4 pb-6 flex flex-col bg-transparent" style="height: 420px;">
 <div class="flex justify-between items-center mb-2 px-4">
 <div>
 <h4 class="text-xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
  <span class="text-xl leading-none">🌐</span> Distribución Global
 </h4>
 <p class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-0.5">Estado actual de todos los mantenimientos históricos</p>
 </div>
 <span class="text-xs font-bold px-3 py-1.5 bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-300 rounded-xl shadow-sm">Tiempo Real</span>
 </div>
 <div class="w-full flex-grow relative flex justify-center items-center pb-8">
 <!-- Wrapper para forzar tamaño pequeño -->
 <div style="height: 250px; width: 100%; max-width: 400px; position: relative; margin: 0 auto;">
 <canvas id="pieChart"></canvas>
 </div>
 </div>
 </div>

  <!-- Slide 3: Ingresos por día (últimos 7) -->
  <div class="w-1/4 px-6 md:px-8 pt-4 pb-6 flex flex-col bg-transparent" style="height: 420px;">
  <div class="flex justify-between items-center mb-10 px-4">
   <div>
   <h4 class="text-xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
    <span class="text-xl leading-none">💵</span> Ingresos por día
   </h4>
   <p class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-0.5">Movimientos de caja reales: ingresos menos egresos por fecha</p>
   </div>
  <span class="text-xs font-bold px-3 py-1.5 bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-200 rounded-xl shadow-sm">Últimos 7 días</span>
  </div>
  <div class="w-full flex-grow relative pl-8 pr-14 pb-8 pt-8">
 <canvas id="ingresosChart"></canvas>
 </div>
 </div>

 <!-- Slide 4: Estadísticas Electrónica -->
 <div class="w-1/4 px-6 md:px-8 pt-4 pb-6 flex flex-col bg-transparent" style="height: 420px;">
 <div class="flex justify-between items-center mb-2 px-4">
 <div>
 <h4 class="text-xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
  <span class="text-xl leading-none">⚡</span> Electrónica
 </h4>
 <p class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-0.5">Estado actual de órdenes de electrónica</p>
 </div>
 <span class="text-xs font-bold px-3 py-1.5 bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300 rounded-xl shadow-sm">Tiempo Real</span>
 </div>
 <div class="w-full flex-grow relative flex justify-center items-center pb-8">
 <div style="height: 250px; width: 100%; max-width: 400px; position: relative; margin: 0 auto;">
 <canvas id="elecSlideDonut"></canvas>
 </div>
 </div>
 </div>

 </div>

<!-- Controles: fondo acrílico traslúcido -->
  <button type="button" id="btnPrev" aria-label="Anterior" class="absolute w-10 h-10 rounded-full flex items-center justify-center z-20 border border-slate-300/80 dark:border-white/10 bg-white/75 dark:bg-white/5 backdrop-blur-md text-slate-800 dark:text-white/70 opacity-75 hover:opacity-100 hover:bg-white dark:hover:bg-white/15 hover:scale-105 shadow-sm hover:shadow-md transition-all duration-300 cursor-pointer" style="top: 50%; left: 15px; transform: translateY(-50%); position: absolute;">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
  </button>
  <button type="button" id="btnNext" aria-label="Siguiente" class="absolute w-10 h-10 rounded-full flex items-center justify-center z-20 border border-slate-300/80 dark:border-white/10 bg-white/75 dark:bg-white/5 backdrop-blur-md text-slate-800 dark:text-white/70 opacity-75 hover:opacity-100 hover:bg-white dark:hover:bg-white/15 hover:scale-105 shadow-sm hover:shadow-md transition-all duration-300 cursor-pointer" style="top: 50%; right: 15px; transform: translateY(-50%); position: absolute;">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
   </button>
 </div>

 <!-- Indicadores (fuera del glass-card para evitar overflow hidden; área táctil WCAG 2.5.8 >= 24px) -->
 <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2 z-10 flex-wrap px-2" id="carouselIndicators">
 <button type="button" aria-label="Ir al gráfico 1" aria-current="true" class="min-w-[32px] min-h-[24px] p-1.5 flex items-center justify-center rounded-full"><span class="block w-8 h-2.5 rounded-full bg-gradient-to-r from-blue-500 to-cyan-400 shadow-md transition-all duration-500 backdrop-blur-sm"></span></button>
 <button type="button" aria-label="Ir al gráfico 2" class="min-w-[24px] min-h-[24px] p-1.5 flex items-center justify-center rounded-full"><span class="block w-2.5 h-2.5 rounded-full bg-slate-400/75 dark:bg-gray-600/60 transition-all duration-500 backdrop-blur-sm hover:bg-slate-500 dark:hover:bg-gray-500/80"></span></button>
 <button type="button" aria-label="Ir al gráfico 3" class="min-w-[24px] min-h-[24px] p-1.5 flex items-center justify-center rounded-full"><span class="block w-2.5 h-2.5 rounded-full bg-slate-400/75 dark:bg-gray-600/60 transition-all duration-500 backdrop-blur-sm hover:bg-slate-500 dark:hover:bg-gray-500/80"></span></button>
 <button type="button" aria-label="Ir al gráfico 4" class="min-w-[24px] min-h-[24px] p-1.5 flex items-center justify-center rounded-full"><span class="block w-2.5 h-2.5 rounded-full bg-slate-400/75 dark:bg-gray-600/60 transition-all duration-500 backdrop-blur-sm hover:bg-slate-500 dark:hover:bg-gray-500/80"></span></button>
 </div>
</div>

<!-- Tarjetas de ingresos (resumen rápido bajo el carrusel) -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
  @php $isSaldoNegativo = isset($cajaSaldoActual) && $cajaSaldoActual < 0; @endphp
  <div class="glass-card hover-glow {{ $isSaldoNegativo ? 'glass-card-red' : 'glass-card-emerald' }} p-4 flex flex-col justify-center relative overflow-hidden group items-center text-center">
  <div class="text-xs font-bold {{ $isSaldoNegativo ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }} uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">💰</span> Saldo en Caja (Histórico)</div>
  <div class="text-2xl font-black {{ $isSaldoNegativo ? 'text-red-600 dark:text-red-400' : 'text-slate-800 dark:text-white' }} z-10">{{ $isSaldoNegativo ? '-' : '' }}$ {{ number_format(abs($cajaSaldoActual ?? 0), 0, ',', '.') }}</div>
  </div>
  @php $isSaldoDiaNegativo = isset($cajaSaldoDia) && $cajaSaldoDia < 0; @endphp
  <div class="glass-card hover-glow {{ $isSaldoDiaNegativo ? 'glass-card-red' : 'glass-card-blue' }} p-4 flex flex-col justify-center relative overflow-hidden group items-center text-center">
  <div class="text-xs font-bold {{ $isSaldoDiaNegativo ? 'text-red-600 dark:text-red-400' : 'text-blue-600 dark:text-blue-400' }} uppercase tracking-widest mb-1 z-10 flex items-center gap-1.5 justify-center"><span class="text-lg">💵</span> Balance Caja (Hoy)</div>
  <div class="text-2xl font-black {{ $isSaldoDiaNegativo ? 'text-red-600 dark:text-red-400' : 'text-slate-800 dark:text-white' }} z-10">{{ $isSaldoDiaNegativo ? '-' : '' }}$ {{ number_format(abs($cajaSaldoDia ?? 0), 0, ',', '.') }}</div>
  </div>
  </div>

<div class="glass-card p-6 md:px-8">

  {{-- Tabs --}}
   <div class="flex items-center gap-1 mb-5" role="tablist" aria-label="Órdenes recientes">
  <button type="button" onclick="switchDashTab('mant')" id="tabBtnMant" role="tab" aria-selected="true" aria-controls="tabPanelMant"
  class="dash-tab-btn px-5 py-2.5 text-sm font-bold rounded-xl transition-all border-b-[3px] border-blue-600 text-blue-700 dark:text-blue-300 bg-blue-50/60 dark:bg-blue-900/20">
  🔧 Mantenimientos
  </button>
  <button type="button" onclick="switchDashTab('elec')" id="tabBtnElec" role="tab" aria-selected="false" aria-controls="tabPanelElec"
  class="dash-tab-btn px-5 py-2.5 text-sm font-bold rounded-xl transition-all border-b-[3px] border-transparent text-gray-500 dark:text-gray-400 hover:text-purple-600 dark:hover:text-purple-300 hover:bg-purple-50/40 dark:hover:bg-purple-900/10">
  ⚡ Electrónica
  </button>
  </div>

 {{-- ═══════════════ TAB: Mantenimientos ═══════════════ --}}
  <div id="tabPanelMant" role="tabpanel" aria-labelledby="tabBtnMant">
  <div class="overflow-x-auto pb-2">
 <table class="ts-table responsive-table w-full">
 <thead>
 <tr>
 <th class="text-center">Orden</th>
 <th class="text-center">Equipo</th>
 <th class="text-center">Costo</th>
 <th class="text-center">Progreso</th>
 <th class="text-center">Estado</th>
 <th class="text-center">Entrada</th>
 <th class="text-center">Días</th>
 <th class="text-center">Salida</th>
 </tr>
 </thead>
 <tbody class="text-sm">
 @forelse($recentMant ?? [] as $m)
 @php
 $fechaEntrada = \Carbon\Carbon::parse($m->fecha_entrada)->startOfDay();
 $fechaFin = $m->fecha_salida 
 ? \Carbon\Carbon::parse($m->fecha_salida)->startOfDay() 
 : \Carbon\Carbon::now()->startOfDay();
 $diasTranscurridos = $fechaEntrada->diffInDays($fechaFin);
 $dim = $m->anulado ? 'opacity-60 grayscale' : '';
 $dimLight = $m->anulado ? 'opacity-60' : '';
 @endphp
 <tr>
 <td class="text-center font-bold whitespace-nowrap {{ $dim }}">
 <a href="{{ route('mantenimientos.index', ['locate' => $m->id]) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:underline no-print-link">
 {{ $m->id_orden }}
 </a>
 </td>
 
 <td class="text-center {{ $dim }}">
 <a href="{{ route('equipos.index') }}#equipo-{{ $m->equipo_id }}" class="flex items-baseline justify-center gap-1 group no-print-link" title="Ver en tabla de equipos" aria-label="Ver en tabla de equipos">
 <span class="font-bold text-slate-800 dark:text-white whitespace-nowrap group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
 {{ $m->equipo->nombre ?? '-' }}
 </span>
 <span class="font-bold text-[13px] text-gray-400 italic whitespace-nowrap">
 ({{ $m->equipo->marca ?? '' }} {{ $m->equipo->modelo ?? '' }})
 </span>
 </a>
 </td>

 <td class="text-center {{ $dim }}">
 <div class="flex flex-col items-center gap-1">
 <span class="font-bold text-gray-900 dark:text-white">$ {{ number_format($m->costo, 0, ',', '.') }}</span>
 @if($m->total_abonado > 0)
 <span class="text-[11px] font-semibold text-green-600">Abonado: $ {{ number_format($m->total_abonado, 0, ',', '.') }}</span>
 <span class="text-[11px] font-semibold text-red-500">Saldo: $ {{ number_format($m->saldo_pendiente, 0, ',', '.') }}</span>
 @endif
 </div>
 </td>

 <td class="text-center {{ $dimLight }}">
 <span class="pill {{ in_array(strtolower($m->estado ?? ''), ['terminado', 'entregado']) ? 'pill-done' : 'pill-pending' }} {{ $m->anulado ? 'opacity-70' : '' }}">
 {{ in_array(strtolower($m->estado ?? ''), ['terminado', 'entregado']) ? '✅' : '⏳' }} {{ strtoupper($m->estado) }}
 </span>
 </td>
 <td class="text-center">
 <span class="pill {{ $m->anulado ? 'pill-anulado' : 'pill-done' }}">
 {{ $m->anulado ? 'ANULADO' : 'ACTIVO' }}
 </span>
 </td>

 <td class="text-center whitespace-nowrap text-gray-600 dark:text-gray-300 {{ $dim }}">{{ $fechaEntrada->format('d/m/Y') }}</td>
 
 <td class="text-center font-bold {{ $dim }}">
 <span class="{{ !$m->fecha_salida && $diasTranscurridos > 3 ? 'text-red-500' : 'text-gray-600 dark:text-gray-400' }}">
 {{ $diasTranscurridos }}
 </span>
 </td>

 <td class="text-center whitespace-nowrap {{ $m->fecha_salida ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400 italic' }} {{ $dim }}">
 {{ $m->fecha_salida ? \Carbon\Carbon::parse($m->fecha_salida)->format('d/m/Y') : 'En proceso' }}
 </td>
 </tr>
 @empty
 <tr>
 <td colspan="8" class="p-8 text-center text-gray-500 dark:text-gray-400">
 No hay mantenimientos registrados recientemente.
 </td>
 </tr>
 @endforelse
 </tbody>
 </table>
 </div>
     <div class="table-footer-btn flex justify-end">
         <a href="{{ route('mantenimientos.reportes') }}" class="btn-primary">
             📈 Ver reporte detallado →
         </a>
     </div>
 </div>

 {{-- ═══════════════ TAB: Electrónica ═══════════════ --}}
  <div id="tabPanelElec" class="hidden" role="tabpanel" aria-labelledby="tabBtnElec">
  <div class="overflow-x-auto pb-2">
 <table class="ts-table table-electronica responsive-table w-full">
 <thead>
 <tr>
 <th class="text-center">Orden</th>
 <th class="text-center">Equipo</th>
 <th class="text-center">Costo</th>
 <th class="text-center">Progreso</th>
 <th class="text-center">Estado</th>
 <th class="text-center">Entrada</th>
 <th class="text-center">Días</th>
 <th class="text-center">Salida</th>
 </tr>
 </thead>
 <tbody class="text-sm">
 @forelse($recentElec ?? [] as $e)
 @php
 $fechaEntrada = \Carbon\Carbon::parse($e->fecha_entrada)->startOfDay();
 $fechaFin = $e->fecha_salida 
 ? \Carbon\Carbon::parse($e->fecha_salida)->startOfDay() 
 : \Carbon\Carbon::now()->startOfDay();
 $diasTranscurridos = $fechaEntrada->diffInDays($fechaFin);
 $dim = $e->anulado ? 'opacity-60 grayscale' : '';
 $dimLight = $e->anulado ? 'opacity-60' : '';
 @endphp
 <tr>
 <td class="text-center font-bold whitespace-nowrap {{ $dim }}">
 <a href="{{ route('electronicas.index', ['locate' => $e->id]) }}" class="text-purple-600 dark:text-purple-400 hover:text-purple-800 dark:hover:text-purple-300 hover:underline no-print-link">
 {{ $e->id_orden }}
 </a>
 </td>

 <td class="text-center {{ $dim }}">
 <a href="{{ route('equipos.index') }}#equipo-{{ $e->equipo_id }}" class="flex items-baseline justify-center gap-1 group no-print-link" title="Ver en tabla de equipos" aria-label="Ver en tabla de equipos">
 <span class="font-bold text-slate-800 dark:text-white whitespace-nowrap group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors">
 {{ $e->equipo->nombre ?? '-' }}
 </span>
 <span class="font-bold text-[13px] text-gray-400 italic whitespace-nowrap">
 ({{ $e->equipo->marca ?? '' }} {{ $e->equipo->modelo ?? '' }})
 </span>
 </a>
 </td>

 <td class="text-center font-bold text-gray-900 dark:text-white {{ $dim }}">
 $ {{ number_format($e->costo, 0, ',', '.') }}
 </td>

 <td class="text-center {{ $dimLight }}">
 <span class="pill {{ $e->estado == 'terminado' ? 'pill-done' : 'pill-pending' }} {{ $e->anulado ? 'opacity-70' : '' }}">
 {{ strtolower($e->estado ?? '') === 'terminado' ? '✅' : '⏳' }} {{ strtoupper($e->estado) }}
 </span>
 </td>
 <td class="text-center">
 <span class="pill {{ $e->anulado ? 'pill-anulado' : 'pill-done' }}">
 {{ $e->anulado ? 'ANULADO' : 'ACTIVO' }}
 </span>
 </td>

 <td class="text-center whitespace-nowrap text-gray-600 dark:text-gray-300 {{ $dim }}">{{ $fechaEntrada->format('d/m/Y') }}</td>
 
 <td class="text-center font-bold {{ $dim }}">
 <span class="{{ !$e->fecha_salida && $diasTranscurridos > 3 ? 'text-red-500' : 'text-gray-600 dark:text-gray-400' }}">
 {{ $diasTranscurridos }}
 </span>
 </td>

 <td class="text-center whitespace-nowrap {{ $e->fecha_salida ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400 italic' }} {{ $dim }}">
 {{ $e->fecha_salida ? \Carbon\Carbon::parse($e->fecha_salida)->format('d/m/Y') : 'En proceso' }}
 </td>
 </tr>
 @empty
 <tr>
 <td colspan="8" class="p-8 text-center text-gray-500 dark:text-gray-400">
 No hay órdenes de electrónica registradas recientemente.
 </td>
 </tr>
 @endforelse
 </tbody>
 </table>
 </div>
     <div class="table-footer-btn flex justify-end">
         <a href="{{ route('electronicas.reportes') }}" class="btn-purple">
             📈 Ver reporte detallado →
         </a>
     </div>
 </div>

</div>

{{-- Script para cambio de tabs --}}
<script>
function switchDashTab(tab) {
  // Paneles
  document.getElementById('tabPanelMant').classList.toggle('hidden', tab !== 'mant');
  document.getElementById('tabPanelElec').classList.toggle('hidden', tab !== 'elec');
  // Botones
  const btnMant = document.getElementById('tabBtnMant');
  const btnElec = document.getElementById('tabBtnElec');
  btnMant.setAttribute('aria-selected', tab === 'mant' ? 'true' : 'false');
  btnElec.setAttribute('aria-selected', tab === 'elec' ? 'true' : 'false');
   const activeClasses = 'border-b-[3px] text-blue-700 dark:text-blue-300 bg-blue-50/60 dark:bg-blue-900/20 border-blue-600';
   const activeClassesPurple = 'border-b-[3px] text-purple-700 dark:text-purple-300 bg-purple-50/60 dark:bg-purple-900/20 border-purple-600';
   const inactiveClasses = 'border-b-[3px] border-transparent text-gray-500 dark:text-gray-400';

  if (tab === 'mant') {
  btnMant.className = 'dash-tab-btn px-5 py-2.5 text-sm font-bold rounded-xl transition-all ' + activeClasses;
  btnElec.className = 'dash-tab-btn px-5 py-2.5 text-sm font-bold rounded-xl transition-all ' + inactiveClasses + ' hover:text-purple-600 dark:hover:text-purple-300 hover:bg-purple-50/40 dark:hover:bg-purple-900/10';
  } else {
  btnElec.className = 'dash-tab-btn px-5 py-2.5 text-sm font-bold rounded-xl transition-all ' + activeClassesPurple;
  btnMant.className = 'dash-tab-btn px-5 py-2.5 text-sm font-bold rounded-xl transition-all ' + inactiveClasses + ' hover:text-blue-600 dark:hover:text-blue-300 hover:bg-blue-50/40 dark:hover:bg-blue-900/10';
  }
}
</script>

<!-- Chart.js CDN -->
<script src="{{ asset('vendor/chart.js/chart.umd.min.js') }}" integrity="sha384-Emf5ZVIUiarAdhkgtqK+5/Z5qIvM6QoVrS+qAVtfyZVuD5lIHrac0me485+Antp0"></script>

<script>
 document.addEventListener('DOMContentLoaded', function() {
 // --- LÓGICA DEL CARRUSEL ---
 const track = document.getElementById('carouselTrack');
 const btnPrev = document.getElementById('btnPrev');
 const btnNext = document.getElementById('btnNext');
 const indicators = document.getElementById('carouselIndicators').children;
 const totalSlides = 4;
 let currentSlide = 0;
 let autoPlayInterval;

 function updateSlide() {
 track.style.transform = `translateX(-${currentSlide * 25}%)`;
        for (let i = 0; i < totalSlides; i++) {
            const ind = indicators[i];
            if (ind) {
                const dot = ind.firstElementChild;
                // F-11: el indicador activo se anuncia
                if (i === currentSlide) ind.setAttribute('aria-current', 'true'); else ind.removeAttribute('aria-current');
                ind.classList.remove('min-w-[32px]', 'min-w-[24px]');
                ind.classList.add(i === currentSlide ? 'min-w-[32px]' : 'min-w-[24px]');
                if (dot) {
                    dot.classList.remove('w-8', 'w-2.5', 'h-3', 'h-2.5', 'bg-gradient-to-r', 'from-blue-500', 'to-cyan-400', 'shadow-md', 'bg-blue-600', 'dark:bg-blue-500', 'bg-gray-300', 'dark:bg-gray-600', 'bg-gray-300/60', 'bg-slate-400/75', 'dark:bg-gray-600/60', 'hover:bg-slate-500', 'dark:hover:bg-gray-500/80');
                    if (i === currentSlide) {
                        dot.classList.add('w-8', 'h-2.5', 'bg-gradient-to-r', 'from-blue-500', 'to-cyan-400', 'shadow-md');
                    } else {
                        dot.classList.add('w-2.5', 'h-2.5', 'bg-slate-400/75', 'dark:bg-gray-600/60', 'hover:bg-slate-500', 'dark:hover:bg-gray-500/80');
                    }
                }
            }
        }
 }

 function nextSlide() {
 currentSlide = (currentSlide + 1) % totalSlides;
 updateSlide();
 }

 function prevSlide() {
 currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
 updateSlide();
 }

 // F-11 (WCAG 2.2.2): sin avance automático si el sistema pide menos movimiento, y en
 // pausa mientras el puntero o el foco están sobre el carrusel.
 const sinMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 function startAutoPlay() {
 if (sinMovimiento) return;
 clearInterval(autoPlayInterval);
 autoPlayInterval = setInterval(nextSlide, 15000); // Demora de 15 SEGUNDOS
 }

 function resetAutoPlay() {
 clearInterval(autoPlayInterval);
 startAutoPlay();
 }

 const zonaCarrusel = track.closest('.relative') || track.parentElement;
 if (zonaCarrusel) {
 zonaCarrusel.addEventListener('mouseenter', () => clearInterval(autoPlayInterval));
 zonaCarrusel.addEventListener('mouseleave', startAutoPlay);
 zonaCarrusel.addEventListener('focusin', () => clearInterval(autoPlayInterval));
 zonaCarrusel.addEventListener('focusout', startAutoPlay);
 // Deslizar con el dedo en celulares y tabletas
 let inicioX = null;
 zonaCarrusel.addEventListener('pointerdown', e => { inicioX = e.clientX; });
 zonaCarrusel.addEventListener('pointerup', e => {
 if (inicioX === null) return;
 const dx = e.clientX - inicioX;
 inicioX = null;
 if (Math.abs(dx) > 50) { dx < 0 ? nextSlide() : prevSlide(); resetAutoPlay(); }
 });
 }

 if (btnNext) btnNext.addEventListener('click', () => { nextSlide(); resetAutoPlay(); });
 if (btnPrev) btnPrev.addEventListener('click', () => { prevSlide(); resetAutoPlay(); });

 Array.from(indicators).forEach((ind, index) => {
 ind.addEventListener('click', () => {
 currentSlide = index;
 updateSlide();
 resetAutoPlay();
 });
 });

 startAutoPlay();
 updateSlide();

 // --- LÓGICA DE GRÁFICOS (CHART.JS) MEJORADA ---
 const getChartLegendColor = () => document.documentElement.classList.contains('dark') ? '#E2E8F0' : '#0F172A';
 const getChartAxisColor = () => document.documentElement.classList.contains('dark') ? '#CBD5E1' : '#1E293B';
 const getChartGridColor = () => document.documentElement.classList.contains('dark') ? 'rgba(148, 163, 184, 0.16)' : 'rgba(100, 116, 139, 0.22)';
 const dashboardCharts = [];

 Chart.defaults.font.family = "'Inter', 'Helvetica Neue', 'Helvetica', 'Arial', sans-serif";
 Chart.defaults.color = getChartAxisColor(); // adaptable claro/oscuro con alto contraste en tema claro

    const legendMarginPlugin = {
        id: 'legendMargin',
        beforeInit(chart) {
            if (chart.config.type !== 'bar') return;
            const originalFit = chart.legend.fit;
            chart.legend.fit = function fit() {
                originalFit.bind(chart.legend)();
                this.height += 12; // Espacio vertical profesional (12px) entre leyendas superiores y las barras
            };
        }
    };
    Chart.register(legendMarginPlugin);

    Chart.Tooltip.positioners.cursorCustom = function(elements, eventPosition) {
        if (!eventPosition) return false;
        return {
            x: eventPosition.x,
            y: eventPosition.y
        };
    };

    Chart.Tooltip.positioners.outwardCursor = function(elements, eventPosition) {
        if (!eventPosition || !elements.length || !this.chart.chartArea) {
            return eventPosition ? { x: eventPosition.x, y: eventPosition.y } : false;
        }
        
        const chartArea = this.chart.chartArea;
        const centerX = (chartArea.left + chartArea.right) / 2;
        const centerY = (chartArea.top + chartArea.bottom) / 2;
        
        const dx = eventPosition.x - centerX;
        const dy = eventPosition.y - centerY;
        const angle = Math.atan2(dy, dx);
        
        // Calculamos el radio exterior. Si la propiedad no existe, calculamos el radio usando el área del gráfico.
        const element = elements[0].element;
        let radius = element.outerRadius;
        if (radius === undefined) {
            radius = Math.min(chartArea.right - chartArea.left, chartArea.bottom - chartArea.top) / 2;
        }
        
        // Apuntamos justo al borde del círculo (añadimos 5px para que no muerda el gráfico)
        return {
            x: centerX + Math.cos(angle) * (radius + 5),
            y: centerY + Math.sin(angle) * (radius + 5)
        };
    };
 
 const chartData = @json($chartData);
 const stats = @json($stats);
 const ingresosData = (chartData && chartData.ingresos) ? chartData.ingresos : [];

 function formatMoneyEs(value) {
 const n = Number(value) || 0;
 return '$ ' + n.toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
 }

 // Configurar gradientes para el gráfico de barras
 const canvasBar = document.getElementById('barChart');
 if (canvasBar) {
 const ctxBar = canvasBar.getContext('2d');
 const gradientBlue = ctxBar.createLinearGradient(0, 0, 0, 400);
 gradientBlue.addColorStop(0, 'rgba(59, 130, 246, 0.9)'); // solid blue
 gradientBlue.addColorStop(1, 'rgba(59, 130, 246, 0.1)'); // transparent blue
 
 const gradientGreen = ctxBar.createLinearGradient(0, 0, 0, 400);
 gradientGreen.addColorStop(0, 'rgba(16, 185, 129, 0.9)'); // solid green
 gradientGreen.addColorStop(1, 'rgba(16, 185, 129, 0.1)'); // transparent green

 const barChart = new Chart(ctxBar, {
 type: 'bar',
 data: {
 labels: chartData.labels,
 datasets: [
 {
 label: 'Equipos Registrados',
 data: chartData.equipos,
 backgroundColor: gradientBlue,
 borderColor: 'rgb(59, 130, 246)',
 borderWidth: 2,
 borderRadius: 6, // bordes muy redondeados
 borderSkipped: false,
 barPercentage: 0.6,
 categoryPercentage: 0.8
 },
 {
 label: 'Mantenimientos Creados',
 data: chartData.mantenimientos,
 backgroundColor: gradientGreen,
 borderColor: 'rgb(16, 185, 129)',
 borderWidth: 2,
 borderRadius: 6,
 borderSkipped: false,
 barPercentage: 0.6,
 categoryPercentage: 0.8
 }
 ]
 },
 options: {
 responsive: true,
 maintainAspectRatio: false,
 interaction: {
 mode: 'index',
 intersect: false,
 },
 plugins: { 
 legend: { 
 position: 'top',
 labels: { usePointStyle: true, padding: 20, color: getChartLegendColor(), font: { weight: 'bold', size: 12.5 } }
 },
                tooltip: {
                    backgroundColor: 'rgba(17, 24, 39, 0.9)',
                    titleFont: { size: 14 },
                    bodyFont: { size: 13 },
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: true,
                    usePointStyle: true,
                    position: 'cursorCustom'
                }
 },
 scales: { 
 y: { 
 beginAtZero: true, 
 ticks: { precision: 0, padding: 10, color: getChartAxisColor(), font: { weight: '600' } },
 grid: { borderDash: [4, 4], color: getChartGridColor(), drawBorder: false }
 },
 x: {
 grid: { display: false, drawBorder: false },
 ticks: { color: getChartLegendColor(), font: { weight: 'bold' }, padding: 10 }
 }
 }
 }
 });
 dashboardCharts.push(barChart);
 }

 // Texto central de la dona: debe dibujarse DESPUÉS de los segmentos (no en beforeDraw) para que no quede tapado.
 const centerTextPlugin = {
 id: 'centerText',
 afterDraw: function(chart) {
 if (chart.config.type !== 'doughnut') return;
        const { ctx, chartArea } = chart;
        if (!chartArea) return;
        const centerX = (chartArea.left + chartArea.right) / 2;
        const centerY = (chartArea.top + chartArea.bottom) / 2;
        const isDark = document.documentElement.classList.contains('dark');

        ctx.save();
        ctx.textBaseline = 'middle';
        ctx.textAlign = 'center';

        const total = chart.config.data.datasets[0].data.reduce(function (a, b) { return a + b; }, 0);

        // Label arriba
        ctx.font = '700 0.92em sans-serif';
        ctx.fillStyle = isDark ? '#CBD5E1' : '#334155';
        ctx.fillText('Total Órdenes', centerX, centerY - 22);
        
        // Número grande centrado
        ctx.font = 'bold 3em sans-serif';
        ctx.fillStyle = isDark ? '#F8FAFC' : '#0F172A';
        ctx.fillText(total, centerX, centerY + 18);

        ctx.restore();
 }
 };

 // Slide 2: Gráfico Circular (Doughnut) mejorado
 const canvasPie = document.getElementById('pieChart');
 if (canvasPie) {
 const ctxPie = canvasPie.getContext('2d');
 
 // Colores degradados para la dona (estilo anterior)
 const gradTerminado = ctxPie.createLinearGradient(0, 0, 0, 400);
 gradTerminado.addColorStop(0, 'rgba(16, 185, 129, 0.9)');
 gradTerminado.addColorStop(1, 'rgba(16, 185, 129, 0.1)');
  
 const gradPendiente = ctxPie.createLinearGradient(0, 0, 0, 400);
 gradPendiente.addColorStop(0, 'rgba(245, 158, 11, 0.9)');
 gradPendiente.addColorStop(1, 'rgba(245, 158, 11, 0.1)');

 const pieChart = new Chart(ctxPie, {
 type: 'doughnut',
 plugins: [centerTextPlugin],
        data: {
            labels: ['Pendientes', 'Terminados'],
            datasets: [{
                data: [
                    {{ $stats['pendientes'] ?? 0 }},
                    {{ $stats['terminados'] ?? 0 }}
                ],
                backgroundColor: [gradPendiente, gradTerminado],
                hoverBackgroundColor: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            layout: { padding: 6 },
 plugins: { 
  legend: { 
  position: 'bottom',
  labels: { 
      usePointStyle: true, 
      padding: 15, 
      color: getChartLegendColor(),
      font: { weight: 'bold', size: 12.5 },
      generateLabels: function(chart) {
          const data = chart.data;
          const labelColor = getChartLegendColor();
          if (data.labels.length && data.datasets.length) {
              return data.labels.map((label, i) => ({
                  text: label,
                  fillStyle: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'][i],
                  strokeStyle: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'][i],
                  fontColor: labelColor,
                  color: labelColor,
                  lineWidth: 0,
                  hidden: !chart.getDataVisibility(i),
                  index: i
              }));
          }
          return [];
      }
  }
  },
                tooltip: {
                    backgroundColor: 'rgba(17, 24, 39, 0.95)',
                    bodyFont: { size: 14, weight: 'bold' },
                     padding: 14,
                     cornerRadius: 10,
                     usePointStyle: true,
                     position: 'cursorCustom',
                     xAlign: function(context) {
                         const chart = context.chart;
                         const tooltip = context.tooltip;
                         if (!chart || !chart.chartArea || !tooltip || tooltip.caretX === undefined) return 'center';
                         const centerX = (chart.chartArea.left + chart.chartArea.right) / 2;
                         return tooltip.caretX < centerX ? 'right' : 'left';
                     },
                     yAlign: function(context) {
                         const chart = context.chart;
                         const tooltip = context.tooltip;
                         if (!chart || !chart.chartArea || !tooltip || tooltip.caretY === undefined) return 'bottom';
                         const centerY = (chart.chartArea.top + chart.chartArea.bottom) / 2;
                         return tooltip.caretY < centerY ? 'bottom' : 'top';
                     },
                     callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            if (label) { label += ':      '; }
                            const val = (context.raw !== undefined && context.raw !== null) ? context.raw : (context.parsed ?? 0);
                            label += val + ' órdenes';
                            return label;
                        }
                    }
                }
            },
            animation: { animateScale: true, animateRotate: true }
        }
 });
 dashboardCharts.push(pieChart);
 }

  const canvasIngresos = document.getElementById('ingresosChart');
  if (canvasIngresos) {
  const ctxIng = canvasIngresos.getContext('2d');

  const gradientBlueIng = ctxIng.createLinearGradient(0, 0, 0, 400);
  gradientBlueIng.addColorStop(0, 'rgba(59, 130, 246, 0.85)'); // blue
  gradientBlueIng.addColorStop(1, 'rgba(59, 130, 246, 0.12)');

  const gradientGreenVenta = ctxIng.createLinearGradient(0, 0, 0, 400);
  gradientGreenVenta.addColorStop(0, 'rgba(34, 197, 94, 0.85)'); // green
  gradientGreenVenta.addColorStop(1, 'rgba(34, 197, 94, 0.12)');

  const gradientOrangeCompra = ctxIng.createLinearGradient(0, 0, 0, 400);
  gradientOrangeCompra.addColorStop(0, 'rgba(249, 115, 22, 0.85)'); // orange
  gradientOrangeCompra.addColorStop(1, 'rgba(249, 115, 22, 0.12)');

  const gradientRedEgreso = ctxIng.createLinearGradient(0, 0, 0, 400);
  gradientRedEgreso.addColorStop(0, 'rgba(239, 68, 68, 0.85)'); // red
  gradientRedEgreso.addColorStop(1, 'rgba(239, 68, 68, 0.12)');

  const ventasData = (chartData && chartData.ventas) ? chartData.ventas : [];
  const comprasData = (chartData && chartData.compras) ? chartData.compras : [];
  const egresosData = (chartData && chartData.egresos) ? chartData.egresos : [];

  const ingresosChart = new Chart(ctxIng, {
  type: 'bar',
  data: {
  labels: chartData.labels,
  datasets: [
  {
  label: 'Ingresos del Día',
  data: ingresosData,
  backgroundColor: gradientBlueIng,
  borderColor: 'rgb(59, 130, 246)',
  borderWidth: 2,
  borderRadius: 6,
  borderSkipped: false,
  barPercentage: 0.55,
  categoryPercentage: 0.85
  },
  {
  label: 'Egresos del Día',
  data: egresosData,
  backgroundColor: gradientRedEgreso,
  borderColor: 'rgb(239, 68, 68)',
  borderWidth: 2,
  borderRadius: 6,
  borderSkipped: false,
  barPercentage: 0.55,
  categoryPercentage: 0.85
  },
  {
  label: 'Ventas del Día',
  data: ventasData,
  backgroundColor: gradientGreenVenta,
  borderColor: 'rgb(34, 197, 94)',
  borderWidth: 2,
  borderRadius: 6,
  borderSkipped: false,
  barPercentage: 0.55,
  categoryPercentage: 0.85
  },
  {
  label: 'Compras del Día',
  data: comprasData,
  backgroundColor: gradientOrangeCompra,
  borderColor: 'rgb(249, 115, 22)',
  borderWidth: 2,
  borderRadius: 6,
  borderSkipped: false,
  barPercentage: 0.55,
  categoryPercentage: 0.85
  }
  ]
  },
 options: {
 responsive: true,
 maintainAspectRatio: false,
 plugins: {
 legend: {
 display: true,
 position: 'top',
 labels: { usePointStyle: true, padding: 15, color: getChartLegendColor(), font: { weight: 'bold', size: 12.5 } }
 },
                tooltip: {
                    backgroundColor: 'rgba(17, 24, 39, 0.9)',
                    padding: 12,
                    cornerRadius: 8,
                    usePointStyle: true,
                    position: 'cursorCustom',
 callbacks: {
 label: function(ctx) {
 return ctx.dataset.label + ': ' + formatMoneyEs(ctx.parsed.y);
 }
 }
 }
 },
 scales: {
 y: {
 beginAtZero: true,
 ticks: {
 precision: 0,
 color: getChartAxisColor(),
 font: { weight: '600' },
 callback: function(v) { return '$ ' + Number(v).toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }
 },
 grid: { borderDash: [4, 4], color: getChartGridColor(), drawBorder: false }
 },
 x: {
 grid: { display: false, drawBorder: false },
 ticks: { color: getChartLegendColor(), font: { weight: 'bold' }, padding: 8 }
 }
 }
 }
 });
 dashboardCharts.push(ingresosChart);
 }

 // Slide 4: Dona Electrónica (Pendientes vs Terminados)
 const canvasSlideDonut = document.getElementById('elecSlideDonut');
 if (canvasSlideDonut) {
  const ctxSD = canvasSlideDonut.getContext('2d');
  const gPendS = ctxSD.createLinearGradient(0, 0, 0, 220);
  gPendS.addColorStop(0, 'rgba(245, 158, 11, 0.9)');
  gPendS.addColorStop(1, 'rgba(245, 158, 11, 0.3)');
  const gTermS = ctxSD.createLinearGradient(0, 0, 0, 220);
  gTermS.addColorStop(0, 'rgba(16, 185, 129, 0.9)');
  gTermS.addColorStop(1, 'rgba(16, 185, 129, 0.3)');

 const slideCenterPlugin = {
 id: 'elecSlideCenter',
 afterDraw(chart) {
 if (chart.config.type !== 'doughnut') return;
 const { ctx, chartArea } = chart;
 if (!chartArea) return;
 const centerX = (chartArea.left + chartArea.right) / 2;
 const centerY = (chartArea.top + chartArea.bottom) / 2;
 const isDark = document.documentElement.classList.contains('dark');
 ctx.save();
 const total = chart.config.data.datasets[0].data.reduce((a, b) => a + b, 0);
 ctx.textBaseline = 'middle';
 ctx.textAlign = 'center';
 // Label arriba
 ctx.font = '700 0.92em sans-serif';
 ctx.fillStyle = isDark ? '#CBD5E1' : '#334155';
 ctx.fillText('Total Órdenes', centerX, centerY - 22);
 // Número grande centrado
 ctx.font = 'bold 3em sans-serif';
 ctx.fillStyle = isDark ? '#F8FAFC' : '#0F172A';
 ctx.fillText(total, centerX, centerY + 18);
 ctx.restore();
 }
 };

 const slideDonut = new Chart(ctxSD, {
 type: 'doughnut',
 plugins: [slideCenterPlugin],
 data: {
 labels: ['Pendientes', 'Terminados'],
 datasets: [{
 data: [{{ $chartData['electronicaPendientes'] }}, {{ $chartData['electronicaTerminados'] }}],
 backgroundColor: [gPendS, gTermS],
 hoverBackgroundColor: ['rgba(245,158,11,1)', 'rgba(16,185,129,1)'],
 borderWidth: 0
 }]
 },
 options: {
 responsive: true,
 maintainAspectRatio: false,
 cutout: '68%',
 layout: { padding: 6 },
 plugins: {
  legend: {
  position: 'bottom',
  labels: { 
      usePointStyle: true, 
      padding: 14, 
      color: getChartLegendColor(),
      font: { weight: 'bold', size: 12.5 },
      generateLabels: function(chart) {
          const data = chart.data;
          const labelColor = getChartLegendColor();
          if (data.labels.length && data.datasets.length) {
              return data.labels.map((label, i) => ({
                  text: label,
                  fillStyle: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'][i],
                  strokeStyle: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'][i],
                  fontColor: labelColor,
                  color: labelColor,
                  lineWidth: 0,
                  hidden: !chart.getDataVisibility(i),
                  index: i
              }));
          }
          return [];
      }
  }
  },
                  tooltip: {
                      backgroundColor: 'rgba(17, 24, 39, 0.95)',
                      bodyFont: { size: 13, weight: 'bold' },
                      padding: 12, cornerRadius: 8, usePointStyle: true,
                      position: 'cursorCustom',
                      xAlign: function(context) {
                          const chart = context.chart;
                          const tooltip = context.tooltip;
                          if (!chart || !chart.chartArea || !tooltip || tooltip.caretX === undefined) return 'center';
                          const centerX = (chart.chartArea.left + chart.chartArea.right) / 2;
                          return tooltip.caretX < centerX ? 'right' : 'left';
                      },
                      yAlign: function(context) {
                          const chart = context.chart;
                          const tooltip = context.tooltip;
                          if (!chart || !chart.chartArea || !tooltip || tooltip.caretY === undefined) return 'bottom';
                          const centerY = (chart.chartArea.top + chart.chartArea.bottom) / 2;
                          return tooltip.caretY < centerY ? 'bottom' : 'top';
                      },
                      callbacks: {
                          label: function(context) {
                              let label = context.label || '';
                              if (label) { label += ':      '; }
                              const val = (context.raw !== undefined && context.raw !== null) ? context.raw : (context.parsed ?? 0);
                              label += val + ' órdenes';
                              return label;
                          }
                      }
                  }
 },
 animation: { animateScale: true, animateRotate: true }
 }
 });
 dashboardCharts.push(slideDonut);
 }

 // Tab Electrónica: Dona Pendientes vs Terminados
 const canvasTabDonut = document.getElementById('elecTabDonut');
 if (canvasTabDonut) {
  const ctxDonut = canvasTabDonut.getContext('2d');
  const gPend = ctxDonut.createLinearGradient(0, 0, 0, 170);
  gPend.addColorStop(0, 'rgba(245, 158, 11, 0.85)');
  gPend.addColorStop(1, 'rgba(245, 158, 11, 0.25)');
  const gTerm = ctxDonut.createLinearGradient(0, 0, 0, 170);
  gTerm.addColorStop(0, 'rgba(16, 185, 129, 0.85)');
  gTerm.addColorStop(1, 'rgba(16, 185, 129, 0.25)');

 const centerPlugin = {
 id: 'elecTabCenter',
 afterDraw(chart) {
 if (chart.config.type !== 'doughnut') return;
 const { width, height, ctx } = chart;
 const isDark = document.documentElement.classList.contains('dark');
 ctx.save();
 const total = chart.config.data.datasets[0].data.reduce((a, b) => a + b, 0);
 ctx.font = 'bold 3em sans-serif';
 ctx.textBaseline = 'middle';
 ctx.textAlign = 'center';
 ctx.fillStyle = isDark ? '#F8FAFC' : '#0F172A';
 ctx.fillText(total, width / 2, height / 2 - 14);
 ctx.font = '700 0.92em sans-serif';
 ctx.fillStyle = isDark ? '#CBD5E1' : '#334155';
 ctx.fillText('Total Órdenes', width / 2, height / 2 + 22);
 ctx.restore();
 }
 };

 const tabDonut = new Chart(ctxDonut, {
 type: 'doughnut',
 plugins: [centerPlugin],
 data: {
 labels: ['Pendientes', 'Terminados'],
 datasets: [{
 data: [{{ $chartData['electronicaPendientes'] }}, {{ $chartData['electronicaTerminados'] }}],
 backgroundColor: [gPend, gTerm],
 hoverBackgroundColor: ['rgba(245,158,11,1)', 'rgba(16,185,129,1)'],
 borderWidth: 0
 }]
 },
 options: {
 responsive: true,
 maintainAspectRatio: false,
 cutout: '68%',
 layout: { padding: 4 },
 plugins: {
  legend: { 
  position: 'bottom', 
  labels: { 
      usePointStyle: true, 
      padding: 8, 
      color: getChartLegendColor(),
      font: { weight: 'bold', size: 11.5 },
      generateLabels: function(chart) {
          const data = chart.data;
          const labelColor = getChartLegendColor();
          if (data.labels.length && data.datasets.length) {
              return data.labels.map((label, i) => ({
                  text: label,
                  fillStyle: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'][i],
                  strokeStyle: ['rgba(245, 158, 11, 1)', 'rgba(16, 185, 129, 1)'][i],
                  fontColor: labelColor,
                  color: labelColor,
                  lineWidth: 0,
                  hidden: !chart.getDataVisibility(i),
                  index: i
              }));
          }
          return [];
      }
  } 
  },
   tooltip: {
       backgroundColor: 'rgba(17, 24, 39, 0.95)',
       bodyFont: { size: 13, weight: 'bold' },
       padding: 12, cornerRadius: 8, usePointStyle: true,
       position: 'cursorCustom',
       xAlign: function(context) {
           const chart = context.chart;
           const tooltip = context.tooltip;
           if (!chart || !chart.chartArea || !tooltip || tooltip.caretX === undefined) return 'center';
           const centerX = (chart.chartArea.left + chart.chartArea.right) / 2;
           return tooltip.caretX < centerX ? 'right' : 'left';
       },
       yAlign: function(context) {
           const chart = context.chart;
           const tooltip = context.tooltip;
           if (!chart || !chart.chartArea || !tooltip || tooltip.caretY === undefined) return 'bottom';
           const centerY = (chart.chartArea.top + chart.chartArea.bottom) / 2;
           return tooltip.caretY < centerY ? 'bottom' : 'top';
       },
       callbacks: {
           label: function(context) {
               let label = context.label || '';
               if (label) { label += ':      '; }
               const val = (context.raw !== undefined && context.raw !== null) ? context.raw : (context.parsed ?? 0);
               label += val + ' órdenes';
               return label;
           }
       }
   }
 },
 animation: { animateScale: true, animateRotate: true }
 }
 });
 dashboardCharts.push(tabDonut);
 }

 // Reactividad inmediata de todos los gráficos del carrusel al alternar entre Tema Claro y Tema Oscuro
 if (typeof MutationObserver !== 'undefined') {
 new MutationObserver(() => {
     const legendCol = getChartLegendColor();
     const axisCol = getChartAxisColor();
     const gridCol = getChartGridColor();
     Chart.defaults.color = axisCol;
     dashboardCharts.forEach(c => {
         if (c.options?.plugins?.legend?.labels) {
             c.options.plugins.legend.labels.color = legendCol;
         }
         if (c.options?.scales?.x?.ticks) {
             c.options.scales.x.ticks.color = legendCol;
         }
         if (c.options?.scales?.y?.ticks) {
             c.options.scales.y.ticks.color = axisCol;
         }
         if (c.options?.scales?.y?.grid) {
             c.options.scales.y.grid.color = gridCol;
         }
         c.update('none');
     });
 }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
 }

 });
</script>
@endsection

