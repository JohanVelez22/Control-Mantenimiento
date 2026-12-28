<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Apertura de Cajón POS</title>
    <style>
        @page { size: 80mm auto; margin: 2mm; }
        body {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 9pt;
            color: #000000;
            width: 72mm;
            margin: 0 auto;
            text-align: center;
        }
        .box { border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 6px 0; margin: 6px 0; }
        .small { font-size: 7.5pt; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div style="font-weight: 700;">{{ $empresa->nombre ?? 'WOLFCORE SYSTEM' }}</div>
    <div class="small">APERTURA MANUAL DE CAJÓN POS</div>
    <div class="box">
        <div><strong>Fecha:</strong> {{ now()->format('d/m/Y h:i A') }}</div>
        <div><strong>Usuario:</strong> {{ $usuario?->name ?? 'Sistema' }}</div>
        <div><strong>Motivo:</strong> {{ $motivo }}</div>
    </div>
    <div class="small">Registrado en auditoría del sistema.</div>
    <div class="no-print" style="margin-top: 12px;">
        <button type="button" onclick="window.print()" style="padding: 6px 12px; font-weight: 700; cursor: pointer;">🖨️ Imprimir / Abrir Cajón</button>
        <button type="button" onclick="window.close()" style="padding: 6px 12px; cursor: pointer;">Cerrar</button>
    </div>
    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 150);
        });
    </script>
</body>
</html>
