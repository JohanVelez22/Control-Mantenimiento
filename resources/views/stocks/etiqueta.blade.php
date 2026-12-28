<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiqueta Código de Barras — {{ $stock->producto }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 16px;
        }
        .toolbar {
            max-width: 760px;
            margin: 0 auto 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }
        .toolbar form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .toolbar label { font-size: 12px; font-weight: 700; color: #334155; }
        .toolbar select, .toolbar input {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }
        .btn {
            padding: 7px 14px;
            border-radius: 8px;
            border: none;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: #2563eb; color: #ffffff; }
        .btn-secondary { background: #e2e8f0; color: #1e293b; }

        .sheet-pos {
            width: 72mm;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 4mm;
        }
        .sheet-a4 {
            max-width: 196mm;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4mm;
        }
        .label-card {
            background: #ffffff;
            border: 1px dashed #94a3b8;
            border-radius: 4px;
            padding: 3mm 3.5mm;
            text-align: center;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .label-company {
            font-size: 7.5pt;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #334155;
            margin-bottom: 1mm;
        }
        .label-name {
            font-size: 8.5pt;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 1.5mm;
            overflow-wrap: break-word;
        }
        .label-svg {
            width: 100%;
            max-width: 62mm;
            margin: 0 auto;
        }
        .label-code {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: 0.12em;
            margin-top: 1mm;
        }
        .label-price {
            font-size: 10pt;
            font-weight: 900;
            margin-top: 1mm;
        }

        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none !important; }
            .label-card { border: 1px solid #e2e8f0; }
            @if($formato === 'pos')
            @page { size: 80mm auto; margin: 2mm; }
            @else
            @page { size: A4 portrait; margin: 8mm; }
            @endif
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <form method="GET" action="{{ route('stocks.etiqueta', $stock) }}">
            <label for="formato">Formato:</label>
            <select name="formato" id="formato" onchange="this.form.submit()">
                <option value="pos" {{ $formato === 'pos' ? 'selected' : '' }}>Térmica POS (80mm)</option>
                <option value="a4" {{ $formato === 'a4' ? 'selected' : '' }}>Hoja A4 (3 columnas)</option>
            </select>
            <label for="copias">Copias:</label>
            <input type="number" name="copias" id="copias" value="{{ $copias }}" min="1" max="40" style="width: 68px;">
            <button type="submit" class="btn btn-secondary">Actualizar</button>
        </form>
        <div style="display:flex; gap:8px;">
            <button type="button" onclick="window.print()" class="btn btn-primary">🖨️ Imprimir ({{ $copias }})</button>
            <button type="button" onclick="window.close()" class="btn btn-secondary">Cerrar</button>
        </div>
    </div>

    <div class="{{ $formato === 'pos' ? 'sheet-pos' : 'sheet-a4' }}">
        @for($i = 0; $i < $copias; $i++)
            <div class="label-card">
                <div class="label-company">{{ $empresa->nombre ?? 'WOLFCORE SYSTEM' }}</div>
                <div class="label-name">{{ \Illuminate\Support\Str::limit($stock->producto, 42) }}</div>
                <div class="label-svg">{!! $svg !!}</div>
                <div class="label-code">{{ $codigo }}</div>
                <div class="label-price">$ {{ number_format((float) $stock->precio_venta, 0, ',', '.') }}</div>
            </div>
        @endfor
    </div>
</body>
</html>
