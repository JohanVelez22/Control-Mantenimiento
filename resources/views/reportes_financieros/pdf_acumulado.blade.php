@php
    $empresa = \App\Models\Configuracion::getGlobal();
    $logoBase64 = null;
    if ($empresa->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($empresa->logo_path)) {
        $type = strtolower((string) pathinfo($empresa->logo_path, PATHINFO_EXTENSION));
        $mime = $type === 'svg' ? 'svg+xml' : ($type === 'jpg' ? 'jpeg' : $type);
        $data = \Illuminate\Support\Facades\Storage::disk('public')->get($empresa->logo_path);
        $logoBase64 = 'data:image/' . $mime . ';base64,' . base64_encode($data);
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Informe Financiero</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page { margin: 25px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1a202c; background: #fff; margin: 0; } /* X-22: margen solo en @page */
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        td, th { overflow-wrap: break-word; word-break: break-word; }

        .report-header {
            display: table;
            width: 100%;
            border-bottom: 2px solid #2d3748;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .header-logo-cell {
            display: table-cell;
            width: 40%;
            vertical-align: middle;
        }
        .header-info-cell {
            display: table-cell;
            width: 60%;
            text-align: right;
            vertical-align: middle;
            font-size: 8px;
            color: #4a5568;
            line-height: 1.3;
        }

        /* Tarjetas resumen */
        .summary-grid { display: table; width: 100%; margin-bottom: 2px; border-spacing: 4px 2px; }
        .summary-grid .card { display: table-cell; width: 25%; border: 1px solid #e2e8f0; border-radius: 4px; padding: 5px 8px; text-align: center; vertical-align: middle; }
        .card .card-label { font-size: 6.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #718096; margin-bottom: 2px; }
        .card .card-value { font-size: 11px; font-weight: 800; }
        .card.ingresos .card-value { color: #000000; }
        .card.egresos  .card-value { color: #000000; }
        .card.mantenimientos .card-value { color: #000000; }
        .card.anulados .card-value { color: #000000; }

        /* Tabla */
        .section-title {
            font-size: 10px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 4px;
            padding-bottom: 3px;
            border-bottom: 1.5px solid #e2e8f0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table { width: 100%; border-collapse: collapse; }
        thead tr th {
            background-color: #2d3748;
            color: #ffffff;
            padding: 5px 6px;
            text-transform: uppercase;
            font-size: 7.5px;
            letter-spacing: 0.5px;
            text-align: center;
            border: 1px solid #cbd5e0;
        }
        tbody tr td {
            border: 1px solid #cbd5e0;
            padding: 4px 6px;
            vertical-align: middle;
            font-size: 8.5px;
        }
        tbody tr:nth-child(even) { background-color: #f7fafc; }
        tbody tr.anulado { opacity: 1.0; }

        td.tipo-badge { text-align: left; }
        .badge {
            font-size: 8.5px;
            font-weight: normal;
            text-transform: uppercase;
        }
        .pill-active  { color: #000000; font-weight: normal; }
        .pill-anulado { color: #000000; font-weight: normal; font-style: italic; }

        td.monto { text-align: center; font-weight: 700; }
        td.monto.positivo { color: #000000; }
        td.monto.negativo { color: #000000; }

        tfoot tr td {
            background: #2d3748;
            color: #ffffff;
            font-weight: 800;
            font-size: 8.5px;
            border: none !important;
            padding: 5px 6px;
        }

        .footer { margin-top: 16px; text-align: right; font-size: 8px; color: #718096; font-style: italic; }
    </style>
    <meta name="paginacion" content='{"x":85,"y":24,"size":7.5,"color":[0.44,0.5,0.59],"font":"Arial, Helvetica, sans-serif"}'>
</head>
<body>
    <div class="report-header">
        <div class="header-logo-cell">
            @if($logoBase64)
                <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: 50px; max-width: 160px; object-fit: contain;">
            @else
                <span style="font-size: 14px; font-weight: bold; color: #1a202c; text-transform: uppercase;">{{ $empresa->nombre }}</span>
            @endif
        </div>
        <div class="header-info-cell">
            <div style="font-size: 11px; font-weight: bold; color: #1a202c; text-transform: uppercase; margin-bottom: 3px;">INFORME FINANCIERO ACUMULADO</div>
            @if($empresa->nit)<div><strong>NIT:</strong> {{ $empresa->nit }}</div>@endif
            @if($empresa->telefono)<div><strong>Tel:</strong> {{ $empresa->telefono }}</div>@endif
            @if($empresa->direccion)<div><strong>Dir:</strong> {{ $empresa->direccion }}</div>@endif
        </div>
    </div>

    <div style="font-size: 9px; color: #4a5568; margin-bottom: 6px; padding: 2px 0;">
        @if(isset($fecha))<strong>Período:</strong> {{ $fecha }} &nbsp;|&nbsp; @endif
        <strong>Generado:</strong> {{ date('d/m/Y h:i A') }}
    </div>

    @if(isset($acumulado))
    <div class="summary-grid" style="margin-bottom: 2px;">
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Mantenimientos</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['facturado_mant'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Electrónica</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['facturado_elec'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Compras</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['compras_inventario'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Ventas</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['ventas_inventario'] ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="summary-grid">
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Ingresos Reales</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['ingresos_caja'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Egresos Reales</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['egresos_caja'] ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="card" style="border-color: #e2e8f0;">
            <div class="card-label">Balance Neto</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['balance_neto'] ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>
    @if(($acumulado['total_por_cobrar'] ?? 0) > 0 || ($acumulado['total_por_pagar'] ?? 0) > 0)
    <div class="summary-grid" style="margin-top: 2px;">
        @if(($acumulado['total_por_cobrar'] ?? 0) > 0)
        <div class="card" style="border-color: #cbd5e0; background-color: #f7fafc;">
            <div class="card-label">Saldos Por Cobrar</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['total_por_cobrar'], 0, ',', '.') }}</div>
        </div>
        @endif
        @if(($acumulado['total_por_pagar'] ?? 0) > 0)
        <div class="card" style="border-color: #cbd5e0; background-color: #f7fafc;">
            <div class="card-label">Saldos Por Pagar</div>
            <div class="card-value" style="color: #000000;">$ {{ number_format($acumulado['total_por_pagar'], 0, ',', '.') }}</div>
        </div>
        @endif
    </div>
    @endif
    @endif

        <p class="section-title">Resumen Consolidado del Período</p>

    <table>
        <thead>
            <tr>
                <th style="width:40%; text-align:left">Categoría</th>
                <th style="width:30%; text-align:center">Cantidad de Movimientos</th>
                <th style="width:30%; text-align:center">Costo Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Mantenimientos</td>
                <td style="text-align:center">{{ $acumulado['total_mantenimientos'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['facturado_mant'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Electrónica</td>
                <td style="text-align:center">{{ $acumulado['total_electronicas'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['facturado_elec'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Compras de Inventario</td>
                <td style="text-align:center">{{ $acumulado['total_compras'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['compras_inventario'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Ventas de Inventario</td>
                <td style="text-align:center">{{ $acumulado['total_ventas'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['ventas_inventario'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            @if(($acumulado['utilidad_ventas'] ?? null) !== null)
            <tr>
                <td>Utilidad bruta de ventas (costo histórico)</td>
                <td style="text-align:center">{{ ($acumulado['items_sin_costo'] ?? 0) > 0 ? $acumulado['items_sin_costo'].' sin costo' : '—' }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['utilidad_ventas'], 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td>Ingresos Reales (Caja)</td>
                <td style="text-align:center">{{ $acumulado['total_ingresos'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['ingresos_caja'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Egresos Reales (Caja)</td>
                <td style="text-align:center">{{ $acumulado['total_egresos'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['egresos_caja'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Movimientos Anulados</td>
                <td style="text-align:center">{{ $acumulado['total_anulados'] ?? 0 }}</td>
                <td class="monto" style="text-align:center">$ {{ number_format($acumulado['total_costo_anulados'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                @php
                    $totalRegistros = ($acumulado['total_mantenimientos'] ?? 0)
                                    + ($acumulado['total_electronicas'] ?? 0)
                                    + ($acumulado['total_compras'] ?? 0)
                                    + ($acumulado['total_ventas'] ?? 0)
                                    + ($acumulado['total_ingresos'] ?? 0)
                                    + ($acumulado['total_egresos'] ?? 0)
                                    + ($acumulado['total_anulados'] ?? 0);
                @endphp
                <td style="text-align:center; padding: 5px 6px; color:#ffffff !important; font-weight:800;"></td>
                <td style="text-align:center; padding: 5px 6px; color:#ffffff !important; font-weight:800;"><span style="position: relative; left: -55px; color:#ffffff !important;">TOTAL REGISTROS:</span> <span style="position: relative; left: -42.5px; color:#ffffff !important;">{{ $totalRegistros }}</span></td>
                <td style="text-align:center; padding: 5px 6px; color:#ffffff !important; font-weight:800; font-size:10.5px; white-space:nowrap;"><span style="position: relative; left: -47px; color:#ffffff !important; font-size:9px;">BALANCE NETO:</span> <span style="position: relative; left: -36px; color:#ffffff !important;">{{ ($acumulado['balance_neto'] ?? 0) < 0 ? '-$ ' . number_format(abs($acumulado['balance_neto'] ?? 0), 0, ',', '.') : '$ ' . number_format($acumulado['balance_neto'] ?? 0, 0, ',', '.') }}</span></td>
            </tr>
        </tfoot>
    </table>

</body>
</html>
