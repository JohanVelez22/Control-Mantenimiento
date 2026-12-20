<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ConceptoCaja;
use App\Models\Configuracion;
use App\Models\Cotizacion;
use App\Models\CotizacionItem;
use App\Models\Factura;
use App\Models\FacturaItem;
use App\Models\MovimientoCaja;
use App\Models\Proveedor;
use App\Models\Stock;
use App\Rules\Facturable;
use App\Services\AnulacionService;
use App\Services\CierreCajaGuard;
use App\Services\OrdenService;
use App\Services\StockService;
use App\Support\Monto;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CotizacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Cotizacion::with(['cliente', 'proveedor', 'user', 'items', 'factura']);

        // F-04: la búsqueda recorre todos los registros, no solo la página visible.
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('codigo', 'like', "%{$s}%")
                    ->orWhereHas('cliente', function ($q3) use ($s) {
                        $q3->where('nombres', 'like', "%{$s}%")
                            ->orWhere('apellidos', 'like', "%{$s}%")
                            ->orWhere('identificacion', 'like', "%{$s}%");
                    })
                    ->orWhereHas('proveedor', fn ($q3) => $q3->where('nombre_razon_social', 'like', "%{$s}%")
                        ->orWhere('identificacion', 'like', "%{$s}%"));
            });
        }

        $cotizaciones = $query->orderBy('id', 'desc')->paginate(15);

        return view('cotizaciones.index', compact('cotizaciones'));
    }

    public function create()
    {
        $clientes = Cliente::activos()->orderBy('nombres')->get();
        $proveedores = Proveedor::activos()->orderBy('nombre_razon_social')->get();
        $stocks = Stock::activos()->where('cantidad', '>', 0)->orderBy('producto')->get();

        return view('cotizaciones.create', compact('clientes', 'proveedores', 'stocks'));
    }

    public function store(Request $request)
    {
        if ($request->has('items') && is_array($request->items)) {
            $itemsNorm = $request->items;
            foreach ($itemsNorm as $k => $it) {
                if (isset($it['precio_unitario']) && is_string($it['precio_unitario'])) {
                    $itemsNorm[$k]['precio_unitario'] = Monto::parse($it['precio_unitario']);
                }
            }
            $request->merge(['items' => $itemsNorm]);
        }

        $request->validate([
            'facturable_global' => ['nullable', new Facturable],
            'cliente_id' => 'nullable|exists:clientes,id',
            'fecha' => 'required|date',
            'validez_dias' => 'required|integer|min:1',
            'notas' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.tipo' => 'required|in:stock,mantenimiento,electronica,libre',
            'items.*.descripcion' => 'required|string',
            'items.*.cantidad' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'items.*.item_id' => 'required_if:items.*.tipo,stock|nullable|exists:stocks,id',
        ]);

        $clienteId = null;
        $proveedorId = null;

        if ($request->filled('facturable_global')) {
            $parts = explode(':', $request->facturable_global);
            if (count($parts) === 2) {
                if ($parts[0] === 'Proveedor') {
                    $proveedorId = (int) $parts[1];
                } else {
                    $clienteId = (int) $parts[1];
                }
            }
        } elseif ($request->filled('cliente_id')) {
            $clienteId = (int) $request->cliente_id;
        }

        if (! $clienteId && ! $proveedorId) {
            return back()->withErrors(['facturable_global' => 'Debe seleccionar un cliente o proveedor destinatario.'])->withInput();
        }

        try {
            DB::beginTransaction();

            $total = 0;
            foreach ($request->items as $item) {
                $total += $item['cantidad'] * $item['precio_unitario'];
            }

            // Generar siguiente código atómicamente usando OrdenService (previene condiciones de carrera)
            $codigo = app(OrdenService::class)->siguiente('COT-', Cotizacion::class, 'codigo');

            $cotizacion = Cotizacion::create([
                'codigo' => $codigo,
                'cliente_id' => $clienteId,
                'proveedor_id' => $proveedorId,
                'fecha' => $request->fecha,
                'validez_dias' => $request->validez_dias,
                'total' => $total,
                'estado' => 'pendiente',
                'notas' => $request->notas,
                'user_id' => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                CotizacionItem::create([
                    'cotizacion_id' => $cotizacion->id,
                    'tipo' => $item['tipo'],
                    'item_id' => $item['tipo'] === 'stock' ? $item['item_id'] : null,
                    'descripcion' => $item['descripcion'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['cantidad'] * $item['precio_unitario'],
                ]);
            }

            DB::commit();

            return redirect()->route('cotizaciones.index')->with('success', 'Cotización creada exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear cotización: '.$e->getMessage());

            $msg = config('app.debug') ? 'Error al crear la cotización: '.$e->getMessage() : 'Error inesperado al crear la cotización.';

            return back()->with('error', $msg)->withInput();
        }
    }

    public function edit(Cotizacion $cotizacion)
    {
        if ($cotizacion->estado !== 'pendiente' || $cotizacion->anulado) {
            return redirect()->route('cotizaciones.show', $cotizacion)->with('error', 'Solo se pueden editar cotizaciones pendientes que no estén anuladas.');
        }

        $clientes = Cliente::where(function ($q) use ($cotizacion) {
            $q->activos();
            if ($cotizacion->cliente_id) {
                $q->orWhere('id', $cotizacion->cliente_id);
            }
        })->orderBy('nombres')->get();

        $proveedores = Proveedor::where(function ($q) use ($cotizacion) {
            $q->activos();
            if ($cotizacion->proveedor_id) {
                $q->orWhere('id', $cotizacion->proveedor_id);
            }
        })->orderBy('nombre_razon_social')->get();

        $stocks = Stock::activos()->where('cantidad', '>', 0)->orderBy('producto')->get();
        $cotizacion->load(['items', 'cliente', 'proveedor']);

        return view('cotizaciones.edit', [
            'cotizacion' => $cotizacion,
            'clientes' => $clientes,
            'proveedores' => $proveedores,
            'stocks' => $stocks,
        ]);
    }

    public function update(Request $request, Cotizacion $cotizacion)
    {
        if ($cotizacion->estado !== 'pendiente' || $cotizacion->anulado) {
            return back()->with('error', 'Solo se pueden editar cotizaciones pendientes que no estén anuladas.');
        }

        if ($request->has('items') && is_array($request->items)) {
            $itemsNorm = $request->items;
            foreach ($itemsNorm as $k => $it) {
                if (isset($it['precio_unitario']) && is_string($it['precio_unitario'])) {
                    $itemsNorm[$k]['precio_unitario'] = Monto::parse($it['precio_unitario']);
                }
            }
            $request->merge(['items' => $itemsNorm]);
        }

        $request->validate([
            'facturable_global' => ['nullable', new Facturable],
            'cliente_id' => 'nullable|exists:clientes,id',
            'fecha' => 'required|date',
            'validez_dias' => 'required|integer|min:1',
            'notas' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.tipo' => 'required|in:stock,mantenimiento,electronica,libre',
            'items.*.descripcion' => 'required|string',
            'items.*.cantidad' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'items.*.item_id' => 'required_if:items.*.tipo,stock|nullable|exists:stocks,id',
        ]);

        $clienteId = null;
        $proveedorId = null;

        if ($request->filled('facturable_global')) {
            $parts = explode(':', $request->facturable_global);
            if (count($parts) === 2) {
                if ($parts[0] === 'Proveedor') {
                    $proveedorId = (int) $parts[1];
                } else {
                    $clienteId = (int) $parts[1];
                }
            }
        } elseif ($request->filled('cliente_id')) {
            $clienteId = (int) $request->cliente_id;
        }

        if (! $clienteId && ! $proveedorId) {
            return back()->withErrors(['facturable_global' => 'Debe seleccionar un cliente o proveedor destinatario.'])->withInput();
        }

        try {
            DB::beginTransaction();

            $cotizacion = Cotizacion::whereKey($cotizacion->id)->lockForUpdate()->firstOrFail();
            if ($cotizacion->estado !== 'pendiente' || $cotizacion->anulado) {
                DB::rollBack();

                return back()->with('error', 'Solo se pueden editar cotizaciones pendientes que no estén anuladas.');
            }

            $total = 0;
            foreach ($request->items as $item) {
                $total += $item['cantidad'] * $item['precio_unitario'];
            }

            $cotizacion->update([
                'cliente_id' => $clienteId,
                'proveedor_id' => $proveedorId,
                'fecha' => $request->fecha,
                'validez_dias' => $request->validez_dias,
                'total' => $total,
                'notas' => $request->notas,
            ]);

            // Eliminar ítems anteriores y crear nuevos
            $cotizacion->items()->delete();

            foreach ($request->items as $item) {
                CotizacionItem::create([
                    'cotizacion_id' => $cotizacion->id,
                    'tipo' => $item['tipo'],
                    'item_id' => $item['tipo'] === 'stock' ? $item['item_id'] : null,
                    'descripcion' => $item['descripcion'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['cantidad'] * $item['precio_unitario'],
                ]);
            }

            DB::commit();

            return redirect()->route('cotizaciones.index')->with('success', 'Cotización actualizada exitosamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al actualizar cotización #{$cotizacion->id}: ".$e->getMessage());

            $msg = config('app.debug') ? 'Error al actualizar: '.$e->getMessage() : 'Error inesperado al actualizar la cotización.';

            return back()->with('error', $msg)->withInput();
        }
    }

    public function show(Cotizacion $cotizacion)
    {
        $cotizacion->load('cliente', 'proveedor', 'items.stock', 'user', 'factura');

        return view('cotizaciones.show', ['cotizacion' => $cotizacion]);
    }

    public function pdf(Cotizacion $cotizacion)
    {
        $cotizacion->load('cliente', 'proveedor', 'items.stock', 'user');
        $empresa = Configuracion::first() ?? new Configuracion;
        $pdf = Pdf::loadView('cotizaciones.pdf', compact('cotizacion', 'empresa'));
        // X-17: el layout de impresión es A4; pedir carta no tenía efecto y confundía.
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('Cotizacion_'.$cotizacion->codigo.'.pdf');
    }

    public function anular(Request $request, Cotizacion $cotizacion)
    {
        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return back()->with('error', $error)->withInput();
        }

        try {
            DB::beginTransaction();

            // M-21: bloquear la fila y releer; con la intención explícita ("anular" o
            // "reactivar") un doble envío ya no revierte la primera acción.
            $cotizacion = Cotizacion::whereKey($cotizacion->id)->lockForUpdate()->firstOrFail();

            // convertir() deja la cotización en estado 'aprobada' con factura_id
            if ($cotizacion->estado === 'aprobada' || $cotizacion->factura_id) {
                DB::rollBack();

                return back()->with('error', 'No se puede anular una cotización que ya ha sido convertida en factura.')->withInput();
            }

            $esAnulacion = ! $cotizacion->anulado;
            if ($error = app(AnulacionService::class)->verificarIntencion($request, $esAnulacion)) {
                DB::rollBack();

                return back()->with('error', $error);
            }
            if ($esAnulacion && ($error = app(AnulacionService::class)->exigirMotivo($request))) {
                DB::rollBack();

                return back()->with('error', $error)->withInput();
            }
            if ($esAnulacion) {
                app(AnulacionService::class)->registrarMotivo($cotizacion, $request, 'Cotización '.$cotizacion->codigo.' anulada');
            }
            $cotizacion->update([
                'anulado' => $esAnulacion,
            ]);

            $mensaje = $esAnulacion
                ? 'Cotización anulada correctamente.'
                : 'Cotización reactivada correctamente.';

            DB::commit();

            return back()->with('success', $mensaje);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error anulando cotización: '.$e->getMessage());

            return back()->with('error', 'Error al cambiar el estado de la cotización. Intente nuevamente.');
        }
    }

    public function rechazar(Request $request, Cotizacion $cotizacion)
    {
        if ($cotizacion->estado !== 'pendiente' || $cotizacion->anulado) {
            return back()->with('error', 'Solo las cotizaciones pendientes y no anuladas pueden ser rechazadas.');
        }

        // Cambio de estado simple (sin contraseña) - se usa desde formulario con confirmación nativa
        $cotizacion->update(['estado' => 'rechazada']);

        return back()->with('success', 'Cotización rechazada correctamente.');
    }

    public function reactivar(Request $request, Cotizacion $cotizacion)
    {
        if ($cotizacion->estado !== 'rechazada') {
            return back()->with('error', 'Solo las cotizaciones rechazadas pueden ser reactivadas.');
        }

        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return back()->with('error', $error)->withInput();
        }

        $cotizacion->anulado = false;
        $cotizacion->estado = 'pendiente';
        $cotizacion->save();

        return back()->with('success', 'Cotización reactivada correctamente.');
    }

    public function convertir($cotizacion)
    {
        $id = $cotizacion instanceof Cotizacion ? $cotizacion->id : (int) $cotizacion;

        // Bloqueo de período: la conversión genera un movimiento con fecha de hoy.
        $hoy = now()->toDateString();
        if (CierreCajaGuard::fechaEstaCerrada($hoy)) {
            return back()->with('error', 'No se puede convertir la cotización: el día de hoy ya tiene cierre de caja registrado.');
        }

        try {
            DB::beginTransaction();

            /** @var Cotizacion $cotizacion */
            $cotizacion = Cotizacion::whereKey($id)->lockForUpdate()->firstOrFail();

            if (CierreCajaGuard::fechaEstaCerrada($hoy)) {
                DB::rollBack();

                return back()->with('error', 'No se puede convertir la cotización: el día de hoy ya tiene cierre de caja registrado.');
            }

            if ($cotizacion->anulado) {
                DB::rollBack();

                return back()->with('error', 'No se puede convertir una cotización anulada.');
            }

            if ($cotizacion->estado !== 'pendiente') {
                DB::rollBack();

                return back()->with('error', 'Esta cotización ya fue procesada o rechazada.');
            }

            // M-22: una cotización vencida tiene precios viejos; convertirla podía generar
            // una venta por debajo del costo actual sin ningún aviso.
            $vence = Carbon::parse($cotizacion->fecha)->startOfDay()->addDays((int) $cotizacion->validez_dias);
            if ($vence->lt(now()->startOfDay())) {
                DB::rollBack();

                return back()->with('error', 'La cotización venció el '.$vence->format('d/m/Y')
                    .'. Edítela para revisar los precios y actualizar la fecha o la validez antes de convertirla.');
            }

            $cotizacion->load('items');

            $esProveedor = ! empty($cotizacion->proveedor_id);
            $tipoMovimiento = $esProveedor ? 'compra' : 'venta';
            $prefijoFactura = $esProveedor ? 'CP-' : 'VT-';

            // Validar y bloquear stock en orden canónico (item_id ASC) para prevenir deadlocks
            $stockItems = $cotizacion->items->filter(fn ($it) => $it->tipo === 'stock' && $it->item_id)->sortBy('item_id');
            $lockedStocks = [];

            // 1. Bloquear filas de stock en orden ascendente estricto
            foreach ($stockItems as $item) {
                if (! isset($lockedStocks[$item->item_id])) {
                    $stock = Stock::where('id', $item->item_id)->lockForUpdate()->first();
                    if (! $stock) {
                        DB::rollBack();

                        return back()->with('error', "El artículo '{$item->descripcion}' ya no existe en el inventario.");
                    }
                    // B-07: un producto anulado no se vende ni se compra.
                    if (! $stock->active) {
                        DB::rollBack();

                        return back()->with('error', "El artículo '{$stock->producto}' está anulado en el inventario. Reactívelo o edite la cotización.");
                    }
                    $lockedStocks[$item->item_id] = $stock;
                }
            }

            // 2. Si es venta a cliente, verificar disponibilidad total requerida
            if (! $esProveedor) {
                $cantidadesRequeridas = [];
                foreach ($stockItems as $item) {
                    $cantidadesRequeridas[$item->item_id] = ($cantidadesRequeridas[$item->item_id] ?? 0) + (int) $item->cantidad;
                }

                foreach ($cantidadesRequeridas as $stockId => $totalRequerido) {
                    $stock = $lockedStocks[$stockId];
                    if (! $stock->tieneDisponible($totalRequerido)) {
                        DB::rollBack();

                        return back()->with('error', "Stock insuficiente para '{$stock->producto}'. Disponible: {$stock->cantidad}, requerido: {$totalRequerido}.");
                    }
                }
            }

            $facturableId = $cotizacion->proveedor_id ?: $cotizacion->cliente_id;
            $facturableType = $esProveedor ? Proveedor::class : Cliente::class;
            $destinatarioNombre = $cotizacion->destinatario_nombre;

            // 1. Crear Factura correspondiente (Compra a Proveedor o Venta a Cliente)
            $factura = Factura::create([
                'numero_factura' => Factura::siguienteNumero($prefijoFactura),
                'tipo_movimiento' => $tipoMovimiento,
                // Una cotización en $0 no deja saldo pendiente
                'estado' => (float) $cotizacion->total > Factura::EPSILON ? 'pendiente_pago' : 'emitida',
                'facturable_id' => $facturableId,
                'facturable_type' => $facturableType,
                'total_documento' => $cotizacion->total,
                'total_pagado' => 0,
                'observaciones' => ($esProveedor ? 'Compra' : 'Venta')." generada automáticamente desde Cotización #{$cotizacion->codigo}".($cotizacion->notas ? "\nNotas: {$cotizacion->notas}" : ''),
                'fecha' => $hoy,
                'user_id' => auth()->id(),
            ]);

            // 2. Marcar cotización como aprobada y asociar la factura generada
            $cotizacion->update([
                'estado' => 'aprobada',
                'factura_id' => $factura->id,
            ]);

            // 3. Crear FacturaItems y ajustar inventario según corresponda reutilizando modelos bloqueados
            foreach ($cotizacion->items as $item) {
                FacturaItem::create([
                    'factura_id' => $factura->id,
                    'stock_id' => $item->tipo === 'stock' ? $item->item_id : null,
                    'descripcion' => $item->descripcion,
                    'cantidad' => $item->cantidad,
                    'precio_unitario' => $item->precio_unitario,
                ]);

                if ($item->tipo === 'stock' && $item->item_id && isset($lockedStocks[$item->item_id])) {
                    $stock = $lockedStocks[$item->item_id];
                    if ($esProveedor) {
                        // M-11: una compra actualiza el costo promedio del artículo.
                        app(StockService::class)->entradaCompra($stock, (int) $item->cantidad, (float) $item->precio_unitario);
                    } else {
                        $stock->decrementarStock((int) $item->cantidad);
                    }
                }
            }

            // 4. Registrar movimiento raíz en Caja para seguimiento de saldos
            $nombreConcepto = $esProveedor ? 'Compra de Inventario' : 'Venta de Inventario';
            $conceptoCaja = ConceptoCaja::firstOrCreate(['nombre' => $nombreConcepto]);
            $tipoMovCaja = $esProveedor ? 'egreso' : 'ingreso';
            $descCaja = $esProveedor ? "Pago compra #{$factura->numero_factura}" : "Cobro venta #{$factura->numero_factura}";

            MovimientoCaja::create([
                'tipo_movimiento' => $tipoMovCaja,
                'tipo_pago' => 'efectivo',
                'monto' => 0,
                'monto_total' => (float) $cotizacion->total,
                'persona' => $destinatarioNombre ?: ($esProveedor ? 'Proveedor' : 'Cliente'),
                'concepto_id' => $conceptoCaja->id,
                'descripcion' => $descCaja,
                'fecha' => $hoy,
                'estado' => 'activo',
                'user_id' => auth()->id(),
                'factura_id' => $factura->id,
            ]);

            DB::commit();

            $labelOperacion = $esProveedor ? 'Compra' : 'Venta';

            return redirect()->route('inventario.facturas.show', $factura->id)
                ->with('success', "Cotización {$cotizacion->codigo} aprobada y convertida en {$labelOperacion} #{$factura->numero_factura} exitosamente.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al convertir cotización: '.$e->getMessage());

            // Los mensajes de dominio (stock, cierre) son para el usuario; los técnicos no.
            return back()->with('error', $e instanceof \DomainException ? $e->getMessage() : 'Error al procesar la conversión. Intente nuevamente.');
        }
    }
}
