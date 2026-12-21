<?php

namespace App\Http\Controllers;

use App\Exports\AcumuladoExport;
use App\Exports\ElectronicasExport;
use App\Exports\MantenimientosExport;
use App\Exports\ReportesFinancierosExport;
use App\Models\Abono;
use App\Models\Electronica;
use App\Models\Factura;
use App\Models\Mantenimiento;
use App\Models\MovimientoCaja;
use App\Support\Esquema;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReporteFinancieroController extends Controller
{
    // ═══════════════════════════════════════════════════════════════
    //  REPORTE DIARIO: Todos los movimientos de una fecha específica
    // ═══════════════════════════════════════════════════════════════

    public function reporteDiario(Request $request)
    {
        $request->validate(['fecha' => 'nullable|date']);

        $fecha = $request->filled('fecha')
            ? Carbon::parse($request->fecha)->toDateString()
            : now()->toDateString();

        // — Mantenimientos ingresados ese día
        $mantenimientos = Mantenimiento::with(['equipo.cliente', 'tecnico'])
            ->whereDia('fecha_entrada', $fecha)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($m) {
                $equipo = $m->equipo->nombre ?? '—';
                $cliente = $m->equipo?->propietario_nombre ?? '—';

                return [
                    'tipo' => 'mantenimiento',
                    'fecha' => $m->fecha_entrada,
                    'codigo' => $m->id_orden,
                    'descripcion' => "{$equipo} ({$cliente})",
                    'monto' => (float) $m->costo,
                    'estado' => $m->estado,
                    'anulado' => (bool) $m->anulado,
                    'icono' => '🔧',
                    'color' => 'blue',
                ];
            });

        // — Electrónicas ingresadas ese día
        $electronicas = Electronica::with(['tecnico', 'equipo.cliente'])
            ->whereDia('fecha_entrada', $fecha)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($e) {
                $equipo = $e->equipo->nombre ?? '—';
                $cliente = $e->equipo?->propietario_nombre ?? '—';

                return [
                    'tipo' => 'electronica',
                    'fecha' => $e->fecha_entrada,
                    'codigo' => $e->id_orden,
                    'descripcion' => "{$equipo} ({$cliente})",
                    'monto' => (float) $e->costo,
                    'estado' => $e->estado,
                    'anulado' => (bool) $e->anulado,
                    'icono' => '⚡',
                    'color' => 'purple',
                ];
            });

        // — Facturas (compras y ventas)
        $facturas = Factura::with('facturable')
            ->whereDia('fecha', $fecha)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($f) {
                $nombre = $f->facturable->nombre ?? $f->facturable->nombre_razon_social ?? '—';

                return [
                    'tipo' => $f->tipo_movimiento,
                    'fecha' => $f->fecha,
                    'codigo' => $f->numero_factura,
                    'descripcion' => "{$nombre}",
                    'monto' => (float) $f->total_documento,
                    'estado' => $f->estado,
                    'anulado' => $f->estado === 'anulada',
                    'icono' => $f->tipo_movimiento === 'compra' ? '📦' : '🛒',
                    'color' => $f->tipo_movimiento === 'compra' ? 'amber' : 'emerald',
                ];
            });

        // — Movimientos de Caja (ingresos/egresos)
        $caja = MovimientoCaja::with('concepto')
            ->whereDia('fecha', $fecha)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($c) {
                $quien = $c->persona ?? $c->empresa ?? 'Anónimo';
                $concepto = $c->concepto->nombre ?? '—';

                return [
                    'tipo' => $c->tipo_movimiento,
                    'fecha' => $c->fecha,
                    'codigo' => $c->id,
                    'descripcion' => "{$quien} — {$concepto}",
                    'monto' => (float) $c->monto,
                    'estado' => $c->estado,
                    'anulado' => (bool) $c->anulado,
                    'icono' => $c->tipo_movimiento === 'ingreso' ? '📈' : '📉',
                    'color' => $c->tipo_movimiento === 'ingreso' ? 'emerald' : 'red',
                ];
            });

        // Unir y ordenar todos por fecha desc
        $movimientos = collect()
            ->merge($mantenimientos)
            ->merge($electronicas)
            ->merge($facturas)
            ->merge($caja)
            ->sortByDesc('fecha')
            ->values();

        // ════════════════════════════════════════════════════════════════════
        // CONSULTAS DIRECTAS A BASE DE DATOS PARA RIGOR CONTABLE (DINERO REAL)
        // ════════════════════════════════════════════════════════════════════
        $movCajaTotales = MovimientoCaja::whereDia('fecha', $fecha)
            ->where('estado', 'activo')
            ->where('anulado', false)
            ->selectRaw("
                SUM(CASE WHEN tipo_movimiento = 'ingreso' AND tipo_pago = 'efectivo' THEN monto ELSE 0 END) as ef_ing,
                SUM(CASE WHEN tipo_movimiento = 'egreso' AND tipo_pago = 'efectivo' THEN monto ELSE 0 END) as ef_eg,
                SUM(CASE WHEN tipo_movimiento = 'ingreso' AND tipo_pago = 'consignacion' THEN monto ELSE 0 END) as con_ing,
                SUM(CASE WHEN tipo_movimiento = 'egreso' AND tipo_pago = 'consignacion' THEN monto ELSE 0 END) as con_eg,
                SUM(CASE WHEN tipo_movimiento = 'ingreso' THEN monto ELSE 0 END) as tot_ing,
                SUM(CASE WHEN tipo_movimiento = 'egreso' THEN monto ELSE 0 END) as tot_eg
            ")
            ->first();

        $efectivoIngresos = (float) ($movCajaTotales->ef_ing ?? 0);
        $efectivoEgresos = (float) ($movCajaTotales->ef_eg ?? 0);
        $consignacionIngresos = (float) ($movCajaTotales->con_ing ?? 0);
        $consignacionEgresos = (float) ($movCajaTotales->con_eg ?? 0);
        $ingresosCaja = (float) ($movCajaTotales->tot_ing ?? 0);
        $egresosCaja = (float) ($movCajaTotales->tot_eg ?? 0);

        $facturadoMant = Mantenimiento::whereDia('fecha_entrada', $fecha)->where('anulado', false)->sum('costo');
        $facturadoElec = Electronica::whereDia('fecha_entrada', $fecha)->where('anulado', false)->sum('costo');

        // Consolidación de totales y saldos de Facturas en una sola consulta
        $facturasAgg = Factura::whereDia('fecha', $fecha)
            ->where('estado', '!=', 'anulada')
            ->selectRaw("
                SUM(CASE WHEN tipo_movimiento = 'venta' THEN total_documento ELSE 0 END) as ventas_inv,
                SUM(CASE WHEN tipo_movimiento = 'compra' THEN total_documento ELSE 0 END) as compras_inv,
                SUM(CASE WHEN tipo_movimiento = 'venta' AND total_documento > total_pagado THEN total_documento - total_pagado ELSE 0 END) as saldo_pend_vta,
                SUM(CASE WHEN tipo_movimiento = 'compra' AND total_documento > total_pagado THEN total_documento - total_pagado ELSE 0 END) as saldo_pend_cmp
            ")
            ->first();

        $ventasInv = (float) ($facturasAgg->ventas_inv ?? 0);
        $comprasInv = (float) ($facturasAgg->compras_inv ?? 0);
        $saldoPendienteVenta = (float) ($facturasAgg->saldo_pend_vta ?? 0);
        $saldoPendienteCompra = (float) ($facturasAgg->saldo_pend_cmp ?? 0);

        $totalAnuladosCount = Mantenimiento::whereDia('fecha_entrada', $fecha)->where('anulado', true)->count()
                            + Electronica::whereDia('fecha_entrada', $fecha)->where('anulado', true)->count()
                            + MovimientoCaja::whereDia('fecha', $fecha)->where('anulado', true)->whereNull('factura_id')->whereNull('abono_id')->count()
                            + Factura::whereDia('fecha', $fecha)->where('estado', 'anulada')->count();

        $montoAnuladosSum = Mantenimiento::whereDia('fecha_entrada', $fecha)->where('anulado', true)->sum('costo')
                            + Electronica::whereDia('fecha_entrada', $fecha)->where('anulado', true)->sum('costo')
                            + MovimientoCaja::whereDia('fecha', $fecha)->where('anulado', true)->whereNull('factura_id')->whereNull('abono_id')->sum('monto')
                            + Factura::whereDia('fecha', $fecha)->where('estado', 'anulada')->sum('total_documento');

        // ════════════════════════════════════════════════════════════════════
        // SALDOS PENDIENTES DEL DÍA (CUENTAS POR COBRAR Y POR PAGAR)
        // ════════════════════════════════════════════════════════════════════

        $cajaPendientesDia = MovimientoCaja::with(['childPayments' => function ($q) {
            $q->where('anulado', false)->where('estado', 'activo');
        }])
            ->whereNull('parent_id')
            ->where('anulado', false)
            ->where('estado', 'activo')
            ->where('monto_total', '>', 0)
            ->whereDia('fecha', $fecha)
            ->get();

        $facturaNumerosDia = Factura::whereDia('fecha', $fecha)->where('estado', '!=', 'anulada')->pluck('numero_factura')->filter()->all();
        $saldoPendienteCajaIngreso = 0;
        $saldoPendienteCajaEgreso = 0;

        foreach ($cajaPendientesDia as $cmov) {
            $isLinkedToFactura = false;
            if ($cmov->factura_id) {
                $isLinkedToFactura = true;
            } elseif ($cmov->descripcion) {
                foreach ($facturaNumerosDia as $fnum) {
                    if (str_contains($cmov->descripcion, $fnum)) {
                        $isLinkedToFactura = true;
                        break;
                    }
                }
                if (! $isLinkedToFactura && (str_contains($cmov->descripcion, '#VT-') || str_contains($cmov->descripcion, '#CP-'))) {
                    if (preg_match('/#(VT-[A-Za-z0-9-]+|CP-[A-Za-z0-9-]+)/', $cmov->descripcion, $match)) {
                        if (Factura::where('numero_factura', $match[1])->where('estado', '!=', 'anulada')->exists()) {
                            $isLinkedToFactura = true;
                        }
                    }
                }
            }

            if ($isLinkedToFactura) {
                continue;
            }

            $pagado = (float) $cmov->monto + (float) $cmov->childPayments->sum('monto');
            $pendiente = max(0, (float) $cmov->monto_total - $pagado);

            if ($pendiente > 0) {
                if ($cmov->tipo_movimiento === 'ingreso') {
                    $saldoPendienteCajaIngreso += $pendiente;
                } elseif ($cmov->tipo_movimiento === 'egreso') {
                    $saldoPendienteCajaEgreso += $pendiente;
                }
            }
        }

        $saldoPendienteMant = (float) Mantenimiento::whereDia('fecha_entrada', $fecha)->where('anulado', false)->with('abonos')->get()->sum(fn ($m) => $m->saldo_pendiente);
        $saldoPendienteElec = (float) Electronica::whereDia('fecha_entrada', $fecha)->where('anulado', false)->with('abonos')->get()->sum(fn ($e) => $e->saldo_pendiente);

        $totalPorCobrar = $saldoPendienteVenta + $saldoPendienteCajaIngreso + $saldoPendienteMant + $saldoPendienteElec;
        $totalPorPagar = $saldoPendienteCompra + $saldoPendienteCajaEgreso;

        $totalPositivos = $ingresosCaja;
        $totalNegativos = $egresosCaja;
        $saldoCaja = $ingresosCaja - $egresosCaja;
        $totalFacturado = $ventasInv + $facturadoMant + $facturadoElec;
        $balanceOperativo = $totalFacturado - $comprasInv;

        $resumen = [
            'total_ingresos' => $ingresosCaja,
            'total_egresos' => $egresosCaja,
            'balance_neto' => $saldoCaja,
            'saldo_caja' => $saldoCaja,
            'total_facturado' => $totalFacturado,
            'balance_operativo' => $balanceOperativo,
            'total_mantenimientos' => $facturadoMant,
            'total_electronica' => $facturadoElec,
            'total_ventas' => $ventasInv,
            'total_compras' => $comprasInv,
            'total_anulados' => $totalAnuladosCount,
            'monto_anulados' => $montoAnuladosSum,
            'efectivo_ingresos' => $efectivoIngresos,
            'efectivo_egresos' => $efectivoEgresos,
            'efectivo_saldo' => $efectivoIngresos - $efectivoEgresos,
            'consignacion_ingresos' => $consignacionIngresos,
            'consignacion_egresos' => $consignacionEgresos,
            'consignacion_saldo' => $consignacionIngresos - $consignacionEgresos,
            'saldo_pendiente_venta' => $saldoPendienteVenta,
            'saldo_pendiente_compra' => $saldoPendienteCompra,
            'saldo_pendiente_caja_ingreso' => $saldoPendienteCajaIngreso,
            'saldo_pendiente_caja_egreso' => $saldoPendienteCajaEgreso,
            'saldo_pendiente_mant' => $saldoPendienteMant,
            'saldo_pendiente_elec' => $saldoPendienteElec,
            'total_por_cobrar' => $totalPorCobrar,
            'total_por_pagar' => $totalPorPagar,
        ];

        if ($request->get('export') === 'excel') {
            return Excel::download(
                new ReportesFinancierosExport($movimientos, $resumen),
                'Reporte_Diario_'.date('Y-m-d_His').'.xlsx'
            );
        }

        if ($request->get('export') === 'pdf') {
            return Pdf::loadView('reportes_financieros.pdf_diario', [
                'movimientos' => $movimientos,
                'resumen' => $resumen,
                'fecha' => Carbon::parse($fecha)->isoFormat('dddd D [de] MMMM [de] YYYY'),
            ])->setPaper('a4', 'portrait')->download('Reporte_Diario_'.date('Y-m-d_His').'.pdf');
        }

        return view('reportes_financieros.diario', compact('movimientos', 'fecha', 'resumen'));
    }

    // ═══════════════════════════════════════════════════════════════
    //  REPORTE ACUMULADO: Totales consolidados de un rango de fechas
    // ═══════════════════════════════════════════════════════════════

    public function reporteAcumulado(Request $request)
    {
        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date',
            'export' => 'nullable|in:excel,pdf',
        ]);

        $desde = $request->filled('desde')
            ? Carbon::parse($request->desde)->startOfDay()
            : now()->startOfMonth();

        $hasta = $request->filled('hasta')
            ? Carbon::parse($request->hasta)->endOfDay()
            : now()->endOfDay();

        // Mantenimientos
        $mantenimientosQuery = Mantenimiento::whereBetween('fecha_entrada', [$desde, $hasta])
            ->where('anulado', false);

        // Electrónicas
        $electronicasQuery = Electronica::whereBetween('fecha_entrada', [$desde, $hasta])
            ->where('anulado', false);

        // Movimientos de Caja
        $cajaBase = MovimientoCaja::where('estado', 'activo')
            ->where('anulado', false)
            ->whereBetween('fecha', [$desde, $hasta]);

        // Facturas
        $facturasBase = Factura::where('estado', '!=', 'anulada')
            ->whereBetween('fecha', [$desde, $hasta]);

        // ════════════════════════════════════════════════════════════════════
        // SALDOS PENDIENTES DEL PERÍODO (CUENTAS POR COBRAR Y POR PAGAR)
        // ════════════════════════════════════════════════════════════════════
        $saldoPendienteVenta = (float) ((clone $facturasBase)->where('tipo_movimiento', 'venta')
            ->selectRaw('SUM(CASE WHEN total_documento > total_pagado THEN total_documento - total_pagado ELSE 0 END) as s')
            ->value('s') ?? 0);
        $saldoPendienteCompra = (float) ((clone $facturasBase)->where('tipo_movimiento', 'compra')
            ->selectRaw('SUM(CASE WHEN total_documento > total_pagado THEN total_documento - total_pagado ELSE 0 END) as s')
            ->value('s') ?? 0);

        $cajaPendientes = MovimientoCaja::with(['childPayments' => function ($q) {
            $q->where('anulado', false)->where('estado', 'activo');
        }])
            ->whereNull('parent_id')
            ->where('anulado', false)
            ->where('estado', 'activo')
            ->where('monto_total', '>', 0)
            ->whereBetween('fecha', [$desde, $hasta])
            ->get();

        $facturaNumeros = (clone $facturasBase)->pluck('numero_factura')->filter()->all();
        $saldoPendienteCajaIngreso = 0;
        $saldoPendienteCajaEgreso = 0;

        foreach ($cajaPendientes as $cmov) {
            // El vínculo directo (factura_id) es la fuente de verdad; la descripción es respaldo legacy
            $isLinkedToFactura = (bool) $cmov->factura_id;
            if (! $isLinkedToFactura && $cmov->descripcion) {
                foreach ($facturaNumeros as $fnum) {
                    if (str_contains($cmov->descripcion, $fnum)) {
                        $isLinkedToFactura = true;
                        break;
                    }
                }
                if (! $isLinkedToFactura && (str_contains($cmov->descripcion, '#VT-') || str_contains($cmov->descripcion, '#CP-'))) {
                    if (preg_match('/#(VT-[A-Za-z0-9-]+|CP-[A-Za-z0-9-]+)/', $cmov->descripcion, $match)) {
                        if (Factura::where('numero_factura', $match[1])->where('estado', '!=', 'anulada')->exists()) {
                            $isLinkedToFactura = true;
                        }
                    }
                }
            }

            if ($isLinkedToFactura) {
                continue;
            }

            $pagado = (float) $cmov->monto + (float) $cmov->childPayments->sum('monto');
            $pendiente = max(0, (float) $cmov->monto_total - $pagado);

            if ($pendiente > 0) {
                if ($cmov->tipo_movimiento === 'ingreso') {
                    $saldoPendienteCajaIngreso += $pendiente;
                } elseif ($cmov->tipo_movimiento === 'egreso') {
                    $saldoPendienteCajaEgreso += $pendiente;
                }
            }
        }

        $mantsIds = (clone $mantenimientosQuery)->pluck('id');
        $mantsCosto = (float) (clone $mantenimientosQuery)->sum('costo');
        $mantsAbonos = (float) Abono::whereIn('mantenimiento_id', $mantsIds)->where('anulado', false)->sum('monto');
        $saldoPendienteMant = max(0.0, round($mantsCosto - $mantsAbonos, 2));

        $elecsIds = (clone $electronicasQuery)->pluck('id');
        $elecsCosto = (float) (clone $electronicasQuery)->sum('costo');
        $elecsAbonos = (float) Abono::whereIn('electronica_id', $elecsIds)->where('anulado', false)->sum('monto');
        $saldoPendienteElec = max(0.0, round($elecsCosto - $elecsAbonos, 2));

        $totalPorCobrar = $saldoPendienteVenta + $saldoPendienteCajaIngreso + $saldoPendienteMant + $saldoPendienteElec;
        $totalPorPagar = $saldoPendienteCompra + $saldoPendienteCajaEgreso;

        // Consolidar agregados en 4 consultas (antes ~20 consultas separadas)
        $mantAgg = (clone $mantenimientosQuery)->selectRaw('COUNT(*) AS total, COALESCE(SUM(costo), 0) AS facturado')->first();
        $elecAgg = (clone $electronicasQuery)->selectRaw('COUNT(*) AS total, COALESCE(SUM(costo), 0) AS facturado')->first();
        $factAgg = (clone $facturasBase)->selectRaw("
            SUM(CASE WHEN tipo_movimiento = 'compra' THEN 1 ELSE 0 END) AS total_compras,
            SUM(CASE WHEN tipo_movimiento = 'venta' THEN 1 ELSE 0 END) AS total_ventas,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'venta' THEN total_documento ELSE 0 END), 0) AS ventas_inventario,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'compra' THEN total_documento ELSE 0 END), 0) AS compras_inventario
        ")->first();
        $cajaAgg = (clone $cajaBase)->selectRaw("
            SUM(CASE WHEN tipo_movimiento = 'ingreso' THEN 1 ELSE 0 END) AS total_ingresos,
            SUM(CASE WHEN tipo_movimiento = 'egreso' THEN 1 ELSE 0 END) AS total_egresos,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'ingreso' THEN monto ELSE 0 END), 0) AS ingresos_caja,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'egreso' THEN monto ELSE 0 END), 0) AS egresos_caja,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'ingreso' AND tipo_pago = 'efectivo' THEN monto ELSE 0 END), 0) AS ingresos_efectivo,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'egreso' AND tipo_pago = 'efectivo' THEN monto ELSE 0 END), 0) AS egresos_efectivo,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'ingreso' AND tipo_pago = 'consignacion' THEN monto ELSE 0 END), 0) AS ingresos_consignacion,
            COALESCE(SUM(CASE WHEN tipo_movimiento = 'egreso' AND tipo_pago = 'consignacion' THEN monto ELSE 0 END), 0) AS egresos_consignacion
        ")->first();

        $mantAnul = Mantenimiento::whereBetween('fecha_entrada', [$desde, $hasta])->where('anulado', true)->selectRaw('COUNT(*) AS c, COALESCE(SUM(costo), 0) AS s')->first();
        $elecAnul = Electronica::whereBetween('fecha_entrada', [$desde, $hasta])->where('anulado', true)->selectRaw('COUNT(*) AS c, COALESCE(SUM(costo), 0) AS s')->first();
        $cajaAnul = MovimientoCaja::whereBetween('fecha', [$desde, $hasta])->where('anulado', true)->whereNull('factura_id')->whereNull('abono_id')->selectRaw('COUNT(*) AS c, COALESCE(SUM(monto), 0) AS s')->first();
        $factAnul = Factura::whereBetween('fecha', [$desde, $hasta])->where('estado', 'anulada')->selectRaw('COUNT(*) AS c, COALESCE(SUM(total_documento), 0) AS s')->first();

        $acumulado = [
            // Conteos
            'total_mantenimientos' => (int) ($mantAgg->total ?? 0),
            'total_electronicas' => (int) ($elecAgg->total ?? 0),
            'total_compras' => (int) ($factAgg->total_compras ?? 0),
            'total_ventas' => (int) ($factAgg->total_ventas ?? 0),
            'total_ingresos' => (int) ($cajaAgg->total_ingresos ?? 0),
            'total_egresos' => (int) ($cajaAgg->total_egresos ?? 0),
            'total_anulados' => (int) ($mantAnul->c ?? 0) + (int) ($elecAnul->c ?? 0) + (int) ($cajaAnul->c ?? 0) + (int) ($factAnul->c ?? 0),
            'total_costo_anulados' => (float) ($mantAnul->s ?? 0) + (float) ($elecAnul->s ?? 0) + (float) ($cajaAnul->s ?? 0) + (float) ($factAnul->s ?? 0),

            // Montos
            'facturado_mant' => (float) ($mantAgg->facturado ?? 0),
            'facturado_elec' => (float) ($elecAgg->facturado ?? 0),
            'ingresos_caja' => (float) ($cajaAgg->ingresos_caja ?? 0),
            'egresos_caja' => (float) ($cajaAgg->egresos_caja ?? 0),
            'ingresos_efectivo' => (float) ($cajaAgg->ingresos_efectivo ?? 0),
            'egresos_efectivo' => (float) ($cajaAgg->egresos_efectivo ?? 0),
            'ingresos_consignacion' => (float) ($cajaAgg->ingresos_consignacion ?? 0),
            'egresos_consignacion' => (float) ($cajaAgg->egresos_consignacion ?? 0),
            'ventas_inventario' => (float) ($factAgg->ventas_inventario ?? 0),
            'compras_inventario' => (float) ($factAgg->compras_inventario ?? 0),

            // Pendientes
            'saldo_pendiente_venta' => $saldoPendienteVenta,
            'saldo_pendiente_compra' => $saldoPendienteCompra,
            'saldo_pendiente_caja_ingreso' => $saldoPendienteCajaIngreso,
            'saldo_pendiente_caja_egreso' => $saldoPendienteCajaEgreso,
            'saldo_pendiente_mant' => $saldoPendienteMant,
            'saldo_pendiente_elec' => $saldoPendienteElec,
            'total_por_cobrar' => $totalPorCobrar,
            'total_por_pagar' => $totalPorPagar,
        ];

        $acumulado['balance_caja'] = $acumulado['ingresos_caja'] - $acumulado['egresos_caja'];
        $acumulado['balance_neto'] = $acumulado['balance_caja'];
        $acumulado['balance_efectivo'] = $acumulado['ingresos_efectivo'] - $acumulado['egresos_efectivo'];
        $acumulado['balance_consignacion'] = $acumulado['ingresos_consignacion'] - $acumulado['egresos_consignacion'];
        $acumulado['total_facturado'] = $acumulado['ventas_inventario'] + $acumulado['facturado_mant'] + $acumulado['facturado_elec'];
        $acumulado['balance_operativo'] = $acumulado['total_facturado'] - $acumulado['compras_inventario'];
        $acumulado['facturado_total'] = $acumulado['total_facturado'];

        // M-11: utilidad bruta de las ventas de inventario con el costo guardado en cada ítem
        // al vender (no con el precio de compra de hoy). null si aún no existe la columna.
        $acumulado['utilidad_ventas'] = null;
        if (Esquema::tiene('factura_items', 'costo_unitario')) {
            $items = DB::table('factura_items as i')
                ->join('facturas as f', 'f.id', '=', 'i.factura_id')
                ->where('f.tipo_movimiento', 'venta')
                ->where('f.estado', '!=', 'anulada')
                ->whereNull('f.deleted_at')
                ->whereBetween('f.fecha', [$desde, $hasta]);
            $acumulado['utilidad_ventas'] = (float) (clone $items)->whereNotNull('i.costo_unitario')
                ->selectRaw('COALESCE(SUM(i.cantidad * (i.precio_unitario - i.costo_unitario)), 0) as u')->value('u');
            $acumulado['items_sin_costo'] = (int) (clone $items)->whereNull('i.costo_unitario')->count();
        }

        // — Mantenimientos en el rango
        $mantenimientosList = Mantenimiento::with(['equipo.cliente', 'equipo.proveedor', 'tecnico'])
            ->whereBetween('fecha_entrada', [$desde, $hasta])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($m) {
                $equipo = $m->equipo->nombre ?? '—';
                $cliente = $m->equipo?->propietario_nombre ?? '—';

                return [
                    'tipo' => 'mantenimiento',
                    'fecha' => $m->fecha_entrada,
                    'codigo' => $m->id_orden,
                    'descripcion' => "{$equipo} ({$cliente})",
                    'monto' => $m->costo,
                    'estado' => $m->estado,
                    'anulado' => $m->anulado,
                    'icono' => '🔧',
                    'color' => 'blue',
                ];
            });

        // — Electrónicas en el rango
        $electronicasList = Electronica::with(['tecnico', 'equipo.cliente', 'equipo.proveedor'])
            ->whereBetween('fecha_entrada', [$desde, $hasta])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($e) {
                $equipo = $e->equipo->nombre ?? '—';
                $cliente = $e->equipo?->propietario_nombre ?? '—';

                return [
                    'tipo' => 'electronica',
                    'fecha' => $e->fecha_entrada,
                    'codigo' => $e->id_orden,
                    'descripcion' => "{$equipo} ({$cliente})",
                    'monto' => $e->costo,
                    'estado' => $e->estado,
                    'anulado' => $e->anulado,
                    'icono' => '⚡',
                    'color' => 'purple',
                ];
            });

        // — Facturas en el rango
        $facturasList = Factura::with('facturable')
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($f) {
                $nombre = $f->facturable->nombre ?? $f->facturable->nombre_razon_social ?? '—';

                return [
                    'tipo' => $f->tipo_movimiento,
                    'fecha' => $f->fecha,
                    'codigo' => $f->numero_factura,
                    'descripcion' => "{$nombre}",
                    'monto' => $f->total_documento,
                    'estado' => $f->estado,
                    'anulado' => $f->estado === 'anulada',
                    'icono' => $f->tipo_movimiento === 'compra' ? '📦' : '🛒',
                    'color' => $f->tipo_movimiento === 'compra' ? 'amber' : 'emerald',
                ];
            });

        // — Movimientos de Caja en el rango
        $cajaList = MovimientoCaja::with('concepto')
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($c) {
                $quien = $c->persona ?? $c->empresa ?? 'Anónimo';
                $concepto = $c->concepto->nombre ?? '—';

                return [
                    'tipo' => $c->tipo_movimiento,
                    'fecha' => $c->fecha,
                    'codigo' => $c->id,
                    'descripcion' => "{$quien} — {$concepto}",
                    'monto' => $c->monto,
                    'estado' => $c->estado,
                    'anulado' => $c->anulado,
                    'icono' => $c->tipo_movimiento === 'ingreso' ? '📈' : '📉',
                    'color' => $c->tipo_movimiento === 'ingreso' ? 'emerald' : 'red',
                ];
            });

        // Unir y ordenar todos por fecha desc
        $movimientos = collect()
            ->merge($mantenimientosList)
            ->merge($electronicasList)
            ->merge($facturasList)
            ->merge($cajaList)
            ->sortByDesc('fecha')
            ->values();

        if ($request->get('export') === 'excel') {
            return Excel::download(
                new AcumuladoExport($acumulado),
                'Reporte_Acumulado_'.date('Y-m-d_His').'.xlsx'
            );
        }

        if ($request->get('export') === 'pdf') {
            if ($limite = $this->limiteExportacion($movimientos->count(), 'pdf')) {
                return $limite;
            }

            return Pdf::loadView('reportes_financieros.pdf_acumulado', [
                'movimientos' => $movimientos,
                'acumulado' => $acumulado,
                'fecha' => "Del {$desde->format('d/m/Y')} al {$hasta->format('d/m/Y')}",
            ])->setPaper('a4', 'portrait')->download('Reporte_Acumulado_'.date('Y-m-d_His').'.pdf');
        }

        return view('reportes_financieros.acumulado', compact('acumulado', 'desde', 'hasta', 'movimientos'));
    }

    // ═══════════════════════════════════════════════════════════════
    //  REPORTE OPERACIONES: Filtro excluyente por tipo
    // ═══════════════════════════════════════════════════════════════

    public function reporteOperaciones(Request $request)
    {
        $request->validate([
            'tipo' => 'nullable|in:solo_mantenimientos,solo_electronica,solo_ingresos,solo_egresos,solo_compras,solo_ventas',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date',
            'export' => 'nullable|in:excel,pdf',
        ]);

        $tipo = $request->get('tipo', 'solo_mantenimientos');
        $desde = $request->filled('desde') ? Carbon::parse($request->desde) : now()->startOfMonth();
        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : now()->endOfDay();

        // Una sola consulta por tipo: la pantalla la pagina, la exportación la trae completa
        // y los totales se calculan sobre toda ella (X-05), sin las anuladas.
        $query = match ($tipo) {
            'solo_mantenimientos' => Mantenimiento::with(['equipo.cliente', 'equipo.proveedor', 'tecnico', 'user'])
                ->whereBetween('fecha_entrada', [$desde, $hasta])
                ->orderBy('fecha_entrada', 'desc'),
            'solo_electronica' => Electronica::with(['equipo.cliente', 'equipo.proveedor', 'tecnico', 'user'])
                ->whereBetween('fecha_entrada', [$desde, $hasta])
                ->orderBy('fecha_entrada', 'desc'),
            'solo_ingresos', 'solo_egresos' => MovimientoCaja::with(['concepto', 'user'])
                ->where('estado', 'activo')
                ->where('anulado', false)
                ->where('tipo_movimiento', $tipo === 'solo_ingresos' ? 'ingreso' : 'egreso')
                ->whereBetween('fecha', [$desde, $hasta])
                ->orderBy('fecha', 'desc'),
            'solo_compras', 'solo_ventas' => Factura::with(['facturable', 'items', 'user'])
                ->where('tipo_movimiento', $tipo === 'solo_compras' ? 'compra' : 'venta')
                ->whereBetween('fecha', [$desde, $hasta])
                ->orderBy('fecha', 'desc'),
            default => Factura::query()->whereRaw('1 = 0'),
        };

        [$columnaMonto, $condicionActivos] = match ($tipo) {
            'solo_mantenimientos', 'solo_electronica' => ['costo', fn ($q) => $q->where('anulado', false)],
            'solo_ingresos', 'solo_egresos' => ['monto', fn ($q) => $q],
            default => ['total_documento', fn ($q) => $q->where('estado', '!=', 'anulada')],
        };
        $totales = [
            'cantidad' => (clone $query)->count(),
            'monto' => (float) $condicionActivos(clone $query)->sum($columnaMonto),
        ];

        $registros = (clone $query)->paginate(10)->withQueryString();

        $tipoLabels = [
            'solo_mantenimientos' => '🔧 Mantenimientos',
            'solo_electronica' => '⚡ Electrónica',
            'solo_ingresos' => '📈 Ingresos de Caja',
            'solo_egresos' => '📉 Egresos de Caja',
            'solo_compras' => '📦 Compras de Inventario',
            'solo_ventas' => '🛒 Ventas de Inventario',
        ];

        if ($limite = $this->limiteExportacion($totales['cantidad'], $request->get('export'))) {
            return $limite;
        }

        if ($request->get('export')) {
            // Obtener todos los registros sin paginación para exportar
            $exportData = (clone $query)->get();

            if ($request->get('export') === 'excel') {
                if ($tipo === 'solo_mantenimientos') {
                    return Excel::download(new MantenimientosExport($exportData), 'Reporte_Operaciones_'.date('Y-m-d_His').'.xlsx');
                } elseif ($tipo === 'solo_electronica') {
                    return Excel::download(new ElectronicasExport($exportData), 'Reporte_Operaciones_'.date('Y-m-d_His').'.xlsx');
                } else {
                    return Excel::download(new ReportesFinancierosExport($exportData), 'Reporte_Operaciones_'.date('Y-m-d_His').'.xlsx');
                }
            }

            if ($request->get('export') === 'pdf') {
                if ($tipo === 'solo_mantenimientos') {
                    return Pdf::loadView('mantenimientos.pdf', [
                        'mantenimientos' => $exportData,
                        'orientation' => 'portrait',
                    ])
                        ->setPaper('a4', 'portrait')
                        ->download('Reporte_Operaciones_'.date('Y-m-d_His').'.pdf');
                } elseif ($tipo === 'solo_electronica') {
                    return Pdf::loadView('electronicas.pdf', [
                        'electronicas' => $exportData,
                        'orientation' => 'portrait',
                    ])
                        ->setPaper('a4', 'portrait')
                        ->download('Reporte_Operaciones_'.date('Y-m-d_His').'.pdf');
                } else {
                    $movimientosMapped = $exportData->map(function ($tx) use ($tipo) {
                        $codigo = '—';
                        if ($tx instanceof MovimientoCaja) {
                            $codigo = $tx->id;
                        } elseif ($tx instanceof Factura) {
                            $codigo = $tx->numero_factura;
                        }

                        return [
                            'codigo' => $codigo,
                            'fecha' => $tx->fecha ?? $tx->fecha_entrada,
                            'tipo' => $tx->tipo_movimiento ?? str_replace('solo_', '', $tipo),
                            'descripcion' => $tx->concepto->nombre ?? $tx->persona ?? ($tx->facturable->nombre_razon_social ?? $tx->facturable->nombre ?? 'N/A'),
                            'monto' => $tx->monto ?? $tx->total_documento ?? 0,
                            'estado' => $tx->estado ?? '—',
                            'anulado' => $tx->anulado ?? (($tx->estado ?? null) === 'anulada'),
                            'icono' => '📋',
                            'color' => 'gray',
                        ];
                    });

                    $activosExport = $movimientosMapped->where('anulado', false);

                    return Pdf::loadView('reportes_financieros.pdf_diario', [
                        'movimientos' => $movimientosMapped,
                        'resumen' => [
                            'total_ingresos' => in_array($tipo, ['solo_ingresos', 'solo_ventas'], true) ? $activosExport->sum('monto') : 0,
                            'total_egresos' => in_array($tipo, ['solo_egresos', 'solo_compras'], true) ? $activosExport->sum('monto') : 0,
                            'total_mantenimientos' => 0,
                            'total_anulados' => $movimientosMapped->where('anulado', true)->count(),
                        ],
                        'fecha' => "Del {$desde->format('d/m/Y')} al {$hasta->format('d/m/Y')} ({$tipoLabels[$tipo]})",
                    ])->setPaper('a4', 'portrait')
                        ->download('Reporte_Operaciones_'.date('Y-m-d_His').'.pdf');
                }
            }
        }

        return view('reportes_financieros.operaciones', compact('registros', 'totales', 'tipo', 'tipoLabels', 'desde', 'hasta'));
    }
}
