<?php

namespace App\Http\Controllers;

use App\Models\Abono;
use App\Models\Cliente;
use App\Models\ConceptoCaja;
use App\Models\Configuracion;
use App\Models\Evento;
use App\Models\Factura;
use App\Models\MovimientoCaja;
use App\Models\Proveedor;
use App\Services\AnulacionService;
use App\Services\CierreCajaGuard;
use App\Services\EfectivoCaja;
use App\Services\PosTicketService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MovimientoCajaController extends Controller
{
    public function index(Request $request)
    {
        $fecha_desde = $request->input('fecha_desde', date('Y-m-01'));
        $fecha_hasta = $request->input('fecha_hasta', date('Y-m-d'));

        // Sincroniza con el request para que Blade coincida
        $request->merge([
            'fecha_desde' => $fecha_desde,
            'fecha_hasta' => $fecha_hasta,
        ]);

        $query = MovimientoCaja::with('concepto', 'user', 'childPayments', 'parent.childPayments', 'factura');

        if ($request->filled('tipo_movimiento') && $request->tipo_movimiento !== 'todos') {
            $query->where('tipo_movimiento', $request->tipo_movimiento);
        }
        if ($request->filled('tipo_pago') && $request->tipo_pago !== 'todos') {
            $query->where('tipo_pago', $request->tipo_pago);
        }

        $query->whereDesdeDia('fecha', $fecha_desde);
        $query->whereHastaDia('fecha', $fecha_hasta);

        if ($request->filled('tipo_entidad') && $request->tipo_entidad !== 'todos') {
            if ($request->tipo_entidad === 'persona') {
                $query->whereNotNull('persona')->where('persona', '!=', '');
            } elseif ($request->tipo_entidad === 'empresa') {
                $query->whereNotNull('empresa')->where('empresa', '!=', '');
            }
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('persona', 'like', "%{$s}%")
                    ->orWhere('empresa', 'like', "%{$s}%")
                    ->orWhere('descripcion', 'like', "%{$s}%")
                    ->orWhereHas('concepto', function ($q2) use ($s) {
                        $q2->where('nombre', 'like', "%{$s}%");
                    });
            });
        }

        $movimientos = $query->orderBy('fecha', 'desc')->orderBy('id', 'desc')->paginate(10);

        // Vincular relaciones cliente y proveedor para la vista (permite enlace ancla #cliente-ID / #proveedor-ID como en Equipos)
        $personas = $movimientos->pluck('persona')->filter()->unique();
        $empresas = $movimientos->pluck('empresa')->filter()->unique();

        $matchedClientes = $personas->isNotEmpty()
            ? Cliente::where(function ($q) use ($personas) {
                $q->whereIn(DB::raw("TRIM(CONCAT(nombres, ' ', COALESCE(apellidos, '')))"), $personas)
                    ->orWhereIn('identificacion', $personas);
            })->get()
            : collect();

        $matchedProveedores = $empresas->isNotEmpty()
            ? Proveedor::where(function ($q) use ($empresas) {
                $q->whereIn('nombre_razon_social', $empresas)
                    ->orWhereIn('identificacion', $empresas);
            })->get()
            : collect();

        $clientLookup = [];
        foreach ($matchedClientes as $c) {
            $clientLookup[trim($c->nombre)] = $c;
            if ($c->identificacion) {
                $clientLookup[trim($c->identificacion)] = $c;
            }
        }

        $proveedorLookup = [];
        foreach ($matchedProveedores as $p) {
            $proveedorLookup[trim($p->nombre_razon_social)] = $p;
            if ($p->identificacion) {
                $proveedorLookup[trim($p->identificacion)] = $p;
            }
        }

        foreach ($movimientos as $m) {
            if ($m->persona && isset($clientLookup[trim($m->persona)])) {
                $m->setRelation('cliente', $clientLookup[trim($m->persona)]);
            }
            if ($m->empresa && isset($proveedorLookup[trim($m->empresa)])) {
                $m->setRelation('proveedor', $proveedorLookup[trim($m->empresa)]);
            }
        }

        // Totales del período filtrado (sin paginar) — EXCLUYE anulados
        $totalesQuery = MovimientoCaja::where('estado', 'activo')->where('anulado', false);
        if ($request->filled('tipo_movimiento') && $request->tipo_movimiento !== 'todos') {
            $totalesQuery->where('tipo_movimiento', $request->tipo_movimiento);
        }
        if ($request->filled('tipo_pago') && $request->tipo_pago !== 'todos') {
            $totalesQuery->where('tipo_pago', $request->tipo_pago);
        }
        if ($request->filled('tipo_entidad') && $request->tipo_entidad !== 'todos') {
            if ($request->tipo_entidad === 'persona') {
                $totalesQuery->whereNotNull('persona')->where('persona', '!=', '');
            } elseif ($request->tipo_entidad === 'empresa') {
                $totalesQuery->whereNotNull('empresa')->where('empresa', '!=', '');
            }
        }

        $totalesQuery->whereDesdeDia('fecha', $fecha_desde);
        $totalesQuery->whereHastaDia('fecha', $fecha_hasta);

        if ($request->filled('search')) {
            $s = $request->search;
            $totalesQuery->where(function ($q) use ($s) {
                $q->where('persona', 'like', "%{$s}%")
                    ->orWhere('empresa', 'like', "%{$s}%")
                    ->orWhere('descripcion', 'like', "%{$s}%")
                    ->orWhereHas('concepto', function ($q2) use ($s) {
                        $q2->where('nombre', 'like', "%{$s}%");
                    });
            });
        }

        $efectivoIngresos = (clone $totalesQuery)->where('tipo_pago', 'efectivo')->where('tipo_movimiento', 'ingreso')->sum('monto');
        $efectivoEgresos = (clone $totalesQuery)->where('tipo_pago', 'efectivo')->where('tipo_movimiento', 'egreso')->sum('monto');

        $consignacionIngresos = (clone $totalesQuery)->where('tipo_pago', 'consignacion')->where('tipo_movimiento', 'ingreso')->sum('monto');
        $consignacionEgresos = (clone $totalesQuery)->where('tipo_pago', 'consignacion')->where('tipo_movimiento', 'egreso')->sum('monto');

        $totales = [
            'ingresos' => (clone $totalesQuery)->where('tipo_movimiento', 'ingreso')->sum('monto'),
            'egresos' => (clone $totalesQuery)->where('tipo_movimiento', 'egreso')->sum('monto'),
            'efectivo' => $efectivoIngresos - $efectivoEgresos,
            'consignacion' => $consignacionIngresos - $consignacionEgresos,
        ];
        $totales['saldo'] = $totales['ingresos'] - $totales['egresos'];

        $conceptos = ConceptoCaja::orderBy('nombre')->get();

        return view('caja.index', compact('movimientos', 'totales', 'conceptos'));
    }

    public function show(MovimientoCaja $movimiento)
    {
        $movimiento->load('concepto', 'user', 'childPayments.user', 'parent');
        // X-23 / ARQ-03: las consultas se hacen aquí, no en la vista.
        $relacionados = $movimiento->consultaPagosRelacionados()
            ->where('id', '!=', $movimiento->id)
            ->orderBy('created_at', 'asc')
            ->get();

        return view('caja.show', compact('movimiento', 'relacionados'));
    }

    public function create()
    {
        // Los conceptos del sistema no se ofrecen para movimientos manuales.
        $conceptos = ConceptoCaja::whereNotIn('nombre', ConceptoCaja::DEL_SISTEMA)->orderBy('nombre')->get();

        $todasEntidades = Cliente::orderBy('nombres')->orderBy('apellidos')
            ->get(['id', 'nombres', 'apellidos', 'identificacion', 'movil'])
            ->map(function ($c) {
                $c->tipo_entidad = 'cliente';
                $c->nombre = $c->nombre;

                return $c;
            })
            ->concat(Proveedor::orderBy('nombre_razon_social')
                ->get(['id', 'nombre_razon_social as nombre', 'identificacion', 'telefono as movil'])
                ->map(function ($p) {
                    $p->tipo_entidad = 'proveedor';

                    return $p;
                }));

        return view('caja.create', compact('conceptos', 'todasEntidades'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'empresa' => 'nullable|string|max:80',
            'persona' => 'nullable|string|max:80',
            'fecha' => 'required|date|before_or_equal:today',
            'concepto_id' => 'required_without:nuevo_concepto|nullable|integer|exists:concepto_cajas,id',
            'nuevo_concepto' => 'required_without:concepto_id|nullable|string|max:80',
            'tipo_movimiento' => 'required|in:ingreso,egreso',
            'tipo_pago' => 'required|in:efectivo,consignacion',
            'monto' => 'required|numeric|min:0.01|decimal:0,2',
            'monto_total' => 'nullable|numeric|min:0|decimal:0,2',
            'descripcion' => 'nullable|string|max:500',
        ]);

        // Validar que al menos empresa o persona esté presente, pero NO ambas
        if (empty($validated['empresa']) && empty($validated['persona'])) {
            return back()->withErrors(['persona' => 'Debe indicar al menos un nombre de persona o empresa.'])->withInput();
        }
        if (! empty($validated['empresa']) && ! empty($validated['persona'])) {
            return back()->withErrors(['persona' => 'No puede ingresar "Persona" y "Empresa" al mismo tiempo. Elija solo uno.'])->withInput();
        }

        if (! empty($validated['monto_total']) && (float) $validated['monto_total'] > 0
            && Factura::superaMonto((float) $validated['monto'], (float) $validated['monto_total'])) {
            return back()->withErrors(['monto' => 'El monto recibido no puede superar el monto total del movimiento.'])->withInput();
        }

        // Bloqueo de período: no se admiten movimientos sobre un día ya cerrado.
        if (CierreCajaGuard::fechaEstaCerrada($validated['fecha'])) {
            return back()->withErrors([
                'fecha' => 'No se pueden registrar movimientos en el '.$validated['fecha'].' porque ese día ya tiene cierre de caja registrado.',
            ])->withInput();
        }

        if ($error = $this->conceptoReservado($validated)) {
            return back()->withErrors(['concepto_id' => $error])->withInput();
        }

        if ($validated['tipo_movimiento'] === 'egreso' && $validated['tipo_pago'] === 'efectivo'
            && ($error = EfectivoCaja::verificarSalida($validated['fecha'], (float) $validated['monto']))) {
            return back()->withErrors(['monto' => $error])->withInput();
        }

        try {
            DB::beginTransaction();

            // Re-verificar dentro de la transacción para cerrar la ventana de carrera
            // entre la comprobación inicial y la inserción.
            if (CierreCajaGuard::fechaEstaCerrada($validated['fecha'])) {
                DB::rollBack();

                return back()->withErrors([
                    'fecha' => 'No se pueden registrar movimientos en el '.$validated['fecha'].' porque ese día ya tiene cierre de caja registrado.',
                ])->withInput();
            }

            if ($validated['tipo_movimiento'] === 'egreso' && $validated['tipo_pago'] === 'efectivo'
                && ($error = EfectivoCaja::verificarSalida($validated['fecha'], (float) $validated['monto']))) {
                DB::rollBack();

                return back()->withErrors(['monto' => $error])->withInput();
            }

            // Si ingresaron un nuevo concepto, crearlo o encontrar el existente
            if (! empty($validated['nuevo_concepto'])) {
                $concepto = ConceptoCaja::firstOrCreate(['nombre' => trim($validated['nuevo_concepto'])]);
                $validated['concepto_id'] = $concepto->id;
            }

            $validated['user_id'] = auth()->id();
            unset($validated['nuevo_concepto']);

            $movimiento = MovimientoCaja::create($validated);
            $this->sincronizarFacturaRelacionada($movimiento);
            DB::commit();

            // Redirigir a la vista de impresión si se solicitó
            if ($request->has('print_after')) {
                return redirect()->route('caja.print', $movimiento->id);
            }

            return redirect()->route('caja.index')->with('success', 'Movimiento registrado correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error guardando movimiento de caja: '.$e->getMessage());

            return redirect()->back()->with('error', 'Error al guardar el movimiento de caja.')->withInput();
        }
    }

    public function edit(MovimientoCaja $movimiento)
    {
        if ($movimiento->anulado || $movimiento->estado === 'anulado') {
            return redirect()->route('caja.index')->with('error', 'Por seguridad, no se puede editar un movimiento de caja que se encuentra anulado.');
        }

        $fechaOrig = $movimiento->fecha ? $movimiento->fecha->toDateString() : null;
        if (CierreCajaGuard::fechaEstaCerrada($fechaOrig)) {
            return redirect()->route('caja.index')->with('error', 'No se puede editar el movimiento: el día '.$fechaOrig.' ya está cerrado y bloqueado por arqueo.');
        }

        $movimiento->load('childPayments.user');
        // Se conserva el concepto actual aunque sea del sistema; los demás del sistema no se ofrecen.
        $conceptos = ConceptoCaja::where(fn ($q) => $q->whereNotIn('nombre', ConceptoCaja::DEL_SISTEMA)->orWhere('id', $movimiento->concepto_id))
            ->orderBy('nombre')->get();

        $todasEntidades = Cliente::orderBy('nombres')->orderBy('apellidos')
            ->get(['id', 'nombres', 'apellidos', 'identificacion', 'movil'])
            ->map(function ($c) {
                $c->tipo_entidad = 'cliente';
                $c->nombre = $c->nombre;

                return $c;
            })
            ->concat(Proveedor::orderBy('nombre_razon_social')
                ->get(['id', 'nombre_razon_social as nombre', 'identificacion', 'telefono as movil'])
                ->map(function ($p) {
                    $p->tipo_entidad = 'proveedor';

                    return $p;
                }));

        return view('caja.edit', compact('movimiento', 'conceptos', 'todasEntidades'));
    }

    public function update(Request $request, MovimientoCaja $movimiento)
    {
        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return redirect()->back()->with('error', $error)->withInput();
        }

        if ($movimiento->anulado || $movimiento->estado === 'anulado') {
            return redirect()->route('caja.index')->with('error', 'Por seguridad, no se puede editar un movimiento de caja que se encuentra anulado.');
        }

        $validated = $request->validate([
            'empresa' => 'nullable|string|max:80',
            'persona' => 'nullable|string|max:80',
            'fecha' => 'required|date|before_or_equal:today',
            'concepto_id' => 'required_without:nuevo_concepto|nullable|integer|exists:concepto_cajas,id',
            'nuevo_concepto' => 'required_without:concepto_id|nullable|string|max:80',
            'tipo_movimiento' => 'required|in:ingreso,egreso',
            'tipo_pago' => 'required|in:efectivo,consignacion',
            'monto' => 'required|numeric|min:0.01|decimal:0,2',
            'monto_total' => 'nullable|numeric|min:0|decimal:0,2',
            'descripcion' => 'nullable|string|max:500',
        ]);

        // Movimientos generados por un abono de orden: su monto, fecha y tipo los gobierna
        // el abono. Editarlos aquí desincronizaba la caja del saldo de la orden.
        if ($movimiento->abono_id) {
            $cambiaMonto = abs((float) $validated['monto'] - (float) $movimiento->monto) > Factura::EPSILON;
            $cambiaFecha = Carbon::parse($validated['fecha'])->toDateString() !== $movimiento->fecha?->toDateString();
            $cambiaTipo = $validated['tipo_movimiento'] !== $movimiento->tipo_movimiento;
            if ($cambiaMonto || $cambiaFecha || $cambiaTipo) {
                return back()->with('error', 'Este movimiento lo generó un abono de una orden: el monto, la fecha y el tipo se modifican desde la orden (eliminando y registrando de nuevo el abono).')->withInput();
            }
        }

        // Pagos de facturas o abonos parciales: su monto no se edita (M-03). Editarlo permitía
        // dejar la factura con pagado > total; la corrección es anular y registrar de nuevo.
        if (($movimiento->factura_id || $movimiento->parent_id)
            && abs((float) $validated['monto'] - (float) $movimiento->monto) > Factura::EPSILON) {
            return back()->withErrors(['monto' => 'El monto de un pago vinculado a una factura o a otro movimiento no se edita: anúlelo y registre el pago correcto.'])->withInput();
        }

        // Pagos de facturas o abonos parciales: no pueden cambiar de ingreso a egreso.
        if (($movimiento->factura_id || $movimiento->parent_id) && $validated['tipo_movimiento'] !== $movimiento->tipo_movimiento) {
            return back()->withErrors(['tipo_movimiento' => 'No se puede cambiar el tipo de un pago vinculado a una factura o a otro movimiento.'])->withInput();
        }

        if (! empty($validated['monto_total']) && (float) $validated['monto_total'] > 0
            && Factura::superaMonto($validated['monto'], $validated['monto_total'])) {
            return back()->withErrors(['monto_total' => 'El valor total no puede ser menor que el monto pagado.'])->withInput();
        }

        // Validar que al menos empresa o persona esté presente, pero NO ambas
        if (empty($validated['empresa']) && empty($validated['persona'])) {
            return back()->withErrors(['persona' => 'Debe indicar al menos un nombre de persona o empresa.'])->withInput();
        }
        if (! empty($validated['empresa']) && ! empty($validated['persona'])) {
            return back()->withErrors(['persona' => 'No puede ingresar "Persona" y "Empresa" al mismo tiempo. Elija solo uno.'])->withInput();
        }

        // Bloqueo de período: ni la fecha original ni la nueva pueden pertenecer a un día cerrado
        $fechaOriginal = $movimiento->fecha ? $movimiento->fecha->toDateString() : null;
        if (CierreCajaGuard::fechaEstaCerrada($fechaOriginal)) {
            return back()->withErrors([
                'fecha' => 'No se puede modificar este movimiento porque su fecha original ('.$fechaOriginal.') ya tiene un cierre de caja registrado.',
            ])->withInput();
        }

        if (CierreCajaGuard::fechaEstaCerrada($validated['fecha'])) {
            return back()->withErrors([
                'fecha' => 'No se pueden registrar o mover movimientos al '.$validated['fecha'].' porque ese día ya tiene cierre de caja registrado.',
            ])->withInput();
        }

        // Un movimiento manual no puede pasar a un concepto del sistema (sí conserva el suyo).
        $cambiaConcepto = ! empty($validated['nuevo_concepto'])
            || (int) ($validated['concepto_id'] ?? 0) !== (int) $movimiento->concepto_id;
        if ($cambiaConcepto && ($error = $this->conceptoReservado($validated))) {
            return back()->withErrors(['concepto_id' => $error])->withInput();
        }

        if ($validated['tipo_movimiento'] === 'egreso' && $validated['tipo_pago'] === 'efectivo'
            && ($error = EfectivoCaja::verificarSalida($validated['fecha'], (float) $validated['monto'], EfectivoCaja::salidaActual($movimiento)))) {
            return back()->withErrors(['monto' => $error])->withInput();
        }

        try {
            DB::beginTransaction();

            if (CierreCajaGuard::fechaEstaCerrada($fechaOriginal) || CierreCajaGuard::fechaEstaCerrada($validated['fecha'])) {
                DB::rollBack();

                return back()->withErrors([
                    'fecha' => 'No se puede modificar movimientos en fechas con cierre de caja registrado.',
                ])->withInput();
            }

            if (! empty($validated['nuevo_concepto'])) {
                $concepto = ConceptoCaja::firstOrCreate(['nombre' => trim($validated['nuevo_concepto'])]);
                $validated['concepto_id'] = $concepto->id;
            }

            unset($validated['nuevo_concepto']);
            $efectivoAntes = EfectivoCaja::actual();
            $movimiento->update($validated);
            $this->sincronizarFacturaRelacionada($movimiento);
            // Bajar un ingreso en efectivo o pasarlo a consignación también saca efectivo de la caja.
            if ($error = EfectivoCaja::verificarCambio($efectivoAntes, 'guardar este cambio')) {
                DB::rollBack();

                return back()->withErrors(['monto' => $error])->withInput();
            }
            DB::commit();

            return redirect()->route('caja.index')->with('success', 'Movimiento actualizado correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error actualizando movimiento de caja: '.$e->getMessage());

            return redirect()->back()->with('error', 'Error al actualizar el movimiento de caja.')->withInput();
        }
    }

    /**
     * Vista de impresión de un movimiento.
     */
    public function print(MovimientoCaja $movimiento)
    {
        $movimiento->load(['concepto', 'user', 'parent.concepto', 'parent.user', 'parent.childPayments.user', 'childPayments.user']);

        $empresa = Configuracion::getGlobal();
        $formato = request('formato', $empresa->formato_factura ?? 'estandar');
        // X-23 / ARQ-03: pagos del documento calculados aquí, no en la plantilla.
        $todosPagos = $movimiento->consultaPagosRelacionados()->orderBy('created_at', 'asc')->get();

        if ($formato === 'pos') {
            $historyCount = ($movimiento->childPayments ? $movimiento->childPayments->count() : 0) + ($movimiento->parent?->childPayments ? $movimiento->parent->childPayments->count() : 0);
            $descLength = strlen($movimiento->descripcion ?? '') + strlen($movimiento->comprobante_numero ?? '');
            $descExtra = ceil($descLength / 35) * 14;
            $fallbackHeight = max(650, 460 + $descExtra + ($historyCount * 28));

            return PosTicketService::streamTicket(
                'caja.print_pos',
                compact('movimiento', 'todosPagos'),
                'ticket_caja_'.$movimiento->id.'.pdf',
                $fallbackHeight
            );
        }

        $pdf = Pdf::loadView('caja.print', compact('movimiento', 'todosPagos'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('comprobante_caja_'.$movimiento->id.'.pdf');
    }

    /**
     * API para crear un nuevo concepto dinámicamente (AJAX).
     */
    public function storeConcepto(Request $request)
    {
        $request->validate(['nombre' => 'required|string|max:80|unique:concepto_cajas,nombre']);
        $concepto = ConceptoCaja::create(['nombre' => trim($request->nombre)]);

        return response()->json(['id' => $concepto->id, 'nombre' => $concepto->nombre]);
    }

    /** Duplicar un movimiento de caja (copia con fecha hoy) */
    public function duplicate(MovimientoCaja $movimiento)
    {
        // M-15: duplicar no guarda nada; abre el formulario de un movimiento nuevo con los
        // datos precargados. El guardado ocurre en store(), con sus validaciones, el cierre
        // de caja y el token de idempotencia. Antes se creaba un movimiento activo de
        // inmediato, que descuadraba la caja si el usuario no lo revisaba.
        //
        // Nunca se heredan los vínculos a documentos (factura, abono, padre): la copia
        // contaría como pago sin que entre dinero. La descripción tampoco arrastra
        // referencias ("#VT-1", "Orden MT-3", "ELC 5") que se lean como vínculo (M-01).
        $descripcion = 'Copia de mov. '.$movimiento->id.': '.preg_replace(
            ['/#(?=[A-Za-z0-9])/', '/\b(Orden|ELC)(\s+)(?=#?[A-Za-z0-9-])/i'],
            ['ref. ', '$1 ref.$2'],
            (string) $movimiento->descripcion
        );

        return redirect()->route('caja.create')
            ->withInput([
                'empresa' => $movimiento->empresa,
                'persona' => $movimiento->persona,
                'fecha' => now()->toDateString(),
                'tipo_movimiento' => $movimiento->tipo_movimiento,
                'tipo_pago' => $movimiento->tipo_pago,
                'monto' => (string) (float) $movimiento->monto,
                'concepto_id' => $movimiento->concepto_id,
                'descripcion' => $descripcion,
            ])
            ->with('success', 'Copia lista para revisar: no se ha guardado nada todavía. Ajusta los datos y presiona Guardar.');
    }

    /** Registrar un abono/pago parcial a este movimiento */
    public function storeAbono(Request $request, MovimientoCaja $movimiento)
    {
        if ($movimiento->anulado || $movimiento->estado !== 'activo') {
            return back()->with('error', 'No se pueden registrar abonos a un movimiento anulado.')->withInput();
        }

        if ($movimiento->factura && ($movimiento->factura->estado === 'anulada' || $movimiento->factura->esta_anulada)) {
            return back()->with('error', 'No se pueden registrar abonos a una factura anulada.')->withInput();
        }

        // Los abonos se registran sobre el movimiento raíz: un "nieto" no cuenta en el saldo.
        if ($movimiento->parent_id) {
            return back()->with('error', 'Registre el abono sobre el movimiento original, no sobre otro abono.')->withInput();
        }

        // Pagos de órdenes (mantenimiento / electrónica): el abono debe pasar por la orden
        // para que su saldo se actualice; desde caja se cobraría dos veces.
        if ($movimiento->abono_id) {
            return back()->with('error', 'Este movimiento pertenece a una orden: registre el abono desde la orden correspondiente.')->withInput();
        }

        $validated = $request->validate([
            'monto_abono' => 'required|numeric|min:0.01|max:9999999999.99|decimal:0,2',
            'fecha' => 'required|date|before_or_equal:today',
            'tipo_pago' => 'required|in:efectivo,consignacion',
            'descripcion' => 'nullable|string|max:500',
        ]);

        if (Factura::superaMonto($validated['monto_abono'], $movimiento->saldo_pendiente)) {
            return back()->with('error', 'El abono supera el saldo pendiente de $'.number_format($movimiento->saldo_pendiente, 0, ',', '.').'.');
        }

        // Bloqueo de período: el abono genera un movimiento de caja.
        if (CierreCajaGuard::fechaEstaCerrada($validated['fecha'])) {
            return back()->withErrors([
                'fecha' => 'No se pueden registrar abonos con fecha '.$validated['fecha'].' porque ese día ya tiene cierre de caja registrado.',
            ])->withInput();
        }

        if ($movimiento->tipo_movimiento === 'egreso' && $validated['tipo_pago'] === 'efectivo'
            && ($error = EfectivoCaja::verificarSalida($validated['fecha'], (float) $validated['monto_abono']))) {
            return back()->with('error', $error)->withInput();
        }

        // Q-10: solo cuenta la fecha del ABONO. El abono es un movimiento nuevo de un día abierto y
        // no modifica la caja del día de la factura; exigir que ese día siguiera abierto dejaba
        // toda venta a crédito imposible de cobrar después de su cierre (las órdenes ya funcionaban así).

        try {
            DB::beginTransaction();

            // Bloqueo pesimista del movimiento para evitar sobre-abono concurrente
            $lockedMov = MovimientoCaja::where('id', $movimiento->id)->lockForUpdate()->first();

            // D-06: revalidar DESPUÉS del bloqueo; una anulación simultánea pudo ganar la carrera
            $facturaBloqueada = $lockedMov?->factura_id ? Factura::whereKey($lockedMov->factura_id)->lockForUpdate()->first() : null;
            if (! $lockedMov || $lockedMov->anulado || $lockedMov->estado !== 'activo' || $facturaBloqueada?->estado === 'anulada') {
                DB::rollBack();

                return back()->with('error', 'El movimiento o su factura fue anulado mientras se registraba el abono.');
            }
            $saldoActual = $lockedMov->saldo_pendiente;

            if (Factura::superaMonto($validated['monto_abono'], $saldoActual)) {
                DB::rollBack();

                return back()->with('error', 'El abono supera el saldo pendiente de $'.number_format($saldoActual, 0, ',', '.').'.');
            }

            if (CierreCajaGuard::fechaEstaCerrada($validated['fecha'])) {
                DB::rollBack();

                return back()->withErrors([
                    'fecha' => 'No se pueden registrar abonos con fecha '.$validated['fecha'].' porque ese día ya tiene cierre de caja registrado.',
                ])->withInput();
            }

            if ($lockedMov->tipo_movimiento === 'egreso' && $validated['tipo_pago'] === 'efectivo'
                && ($error = EfectivoCaja::verificarSalida($validated['fecha'], (float) $validated['monto_abono']))) {
                DB::rollBack();

                return back()->with('error', $error)->withInput();
            }

            $numFactura = null;
            if (preg_match('/#([A-Za-z0-9-]+)/', $movimiento->descripcion, $matches)) {
                $numFactura = $matches[1];
            }

            $esPagoCompleto = ($validated['monto_abono'] >= $saldoActual - Factura::EPSILON);

            $descAbono = $validated['descripcion'] ?? null;
            if (! $descAbono) {
                if ($numFactura) {
                    $descAbono = $esPagoCompleto
                        ? 'Pago final de saldo #'.$numFactura
                        : 'Abono parcial a #'.$numFactura;
                } else {
                    $descAbono = $esPagoCompleto
                        ? 'Pago final de saldo (Movimiento #'.$movimiento->id.')'
                        : 'Abono parcial a movimiento #'.$movimiento->id;
                }
            } elseif ($numFactura && ! str_contains($descAbono, '#'.$numFactura)) {
                $descAbono .= ' (Ref #'.$numFactura.')';
            }

            MovimientoCaja::create([
                'empresa' => $movimiento->empresa,
                'persona' => $movimiento->persona,
                'fecha' => $validated['fecha'],
                'concepto_id' => $movimiento->concepto_id,
                'tipo_movimiento' => $movimiento->tipo_movimiento,
                'tipo_pago' => $validated['tipo_pago'],
                'monto' => $validated['monto_abono'],
                'monto_total' => 0, // Los abonos parciales no tienen total propio
                'descripcion' => $descAbono,
                'estado' => 'activo',
                'anulado' => false,
                'user_id' => auth()->id(),
                'parent_id' => $movimiento->id,
                'factura_id' => $movimiento->factura_id,
            ]);

            $this->sincronizarFacturaRelacionada($movimiento);

            DB::commit();

            return back()->with('success', 'Abono de $'.number_format($validated['monto_abono'], 0, ',', '.').' registrado correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error registrando abono de caja: '.$e->getMessage());

            return back()->with('error', 'Error al registrar el abono. Intente nuevamente.');
        }
    }

    public function anular(Request $request, MovimientoCaja $movimiento)
    {
        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return redirect()->back()->with('error', $error)->withInput();
        }

        try {
            DB::beginTransaction();

            $movimiento = MovimientoCaja::whereKey($movimiento->id)->lockForUpdate()->firstOrFail();
            $esAnulacion = ! $movimiento->anulado;
            $efectivoAntes = EfectivoCaja::actual();

            // Un día con cierre de caja no se modifica (ni anular ni reactivar): el arqueo
            // histórico quedaría desactualizado. Para corregirlo se elimina primero el cierre.
            $fechaMov = $movimiento->fecha?->toDateString();
            if (CierreCajaGuard::fechaEstaCerrada($fechaMov)) {
                DB::rollBack();

                return redirect()->back()->with('error', "No se puede modificar este movimiento: el día {$fechaMov} ya tiene cierre de caja. Elimine primero el cierre de ese día.");
            }

            if ($error = app(AnulacionService::class)->verificarIntencion($request, $esAnulacion)) {
                DB::rollBack();

                return redirect()->back()->with('error', $error);
            }

            // Reactivar un pago cuyo documento está anulado volvería a contar ese dinero en caja.
            if (! $esAnulacion && ($bloqueo = $this->motivoBloqueoReactivacion($movimiento))) {
                DB::rollBack();

                return redirect()->back()->with('error', $bloqueo);
            }

            if ($esAnulacion && ($error = app(AnulacionService::class)->exigirMotivo($request))) {
                DB::rollBack();

                return redirect()->back()->with('error', $error)->withInput();
            }

            // Verificar que ningún abono hijo afectado pertenezca a un día cerrado antes de mutar (P0-2)
            $childMovs = $movimiento->childPayments()->lockForUpdate()->get();
            $hijosAfectados = $esAnulacion
                ? $childMovs->filter(fn ($c) => ! $c->anulado)
                : $childMovs->filter(fn ($c) => $c->anulado && $c->anulado_en_cascada);

            foreach ($hijosAfectados as $child) {
                $fechaHijo = $child->fecha ? $child->fecha->toDateString() : null;
                if ($fechaHijo && CierreCajaGuard::fechaEstaCerrada($fechaHijo)) {
                    DB::rollBack();

                    return redirect()->back()->with(
                        'error',
                        'No se puede '.($esAnulacion ? 'anular' : 'reactivar')." este movimiento: tiene un abono asociado con fecha {$fechaHijo} que ya tiene cierre de caja registrado."
                    );
                }
            }

            // Anular movimiento principal
            if ($esAnulacion) {
                app(AnulacionService::class)->registrarMotivo($movimiento, $request, 'Movimiento de caja '.$movimiento->id.' anulado');
            }
            $movimiento->update([
                'anulado' => $esAnulacion,
                'estado' => $esAnulacion ? 'anulado' : 'activo',
                'anulado_en_cascada' => false,
            ]);

            // Sincronizar Abono asociado si existe (anulación individual, no en cascada)
            if ($movimiento->abono_id && ($abono = Abono::find($movimiento->abono_id))) {
                $abono->update(['anulado' => $esAnulacion, 'anulado_en_cascada' => false]);
            }

            // Anular o restaurar únicamente los abonos afectados en cascada (no resucitar abonos anulados individualmente)
            foreach ($hijosAfectados as $child) {
                $child->update([
                    'anulado' => $esAnulacion,
                    'estado' => $esAnulacion ? 'anulado' : 'activo',
                    'anulado_en_cascada' => $esAnulacion,
                ]);
                if ($child->abono_id && ($abonoHijo = Abono::find($child->abono_id))) {
                    $abonoHijo->update(['anulado' => $esAnulacion, 'anulado_en_cascada' => $esAnulacion]);
                }
            }

            $this->sincronizarFacturaRelacionada($movimiento);

            $fechaMov = $movimiento->fecha ? $movimiento->fecha->toDateString() : null;
            if ($error = EfectivoCaja::verificarCambio($efectivoAntes, $esAnulacion ? 'anular este movimiento' : 'reactivar este movimiento', $fechaMov)) {
                DB::rollBack();

                return redirect()->back()->with('error', $error);
            }

            DB::commit();

            return redirect()->back()->with('success', $esAnulacion ? 'Movimiento y sus abonos anulados correctamente.' : 'Movimiento y sus abonos reactivados correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error anulando movimiento de caja: '.$e->getMessage());

            return redirect()->back()->with('error', 'Error al anular el movimiento de caja.');
        }
    }

    /**
     * Motivo por el que un movimiento anulado no puede reactivarse, o null si puede.
     */
    private function motivoBloqueoReactivacion(MovimientoCaja $movimiento): ?string
    {
        if ($movimiento->factura_id && $movimiento->factura) {
            if ($movimiento->factura->estado === 'anulada') {
                return 'No se puede reactivar: la factura '.$movimiento->factura->numero_factura.' está anulada. Reactive primero la factura.';
            }
            $montoHijosCascada = (float) $movimiento->childPayments()
                ->where('anulado', true)
                ->where('anulado_en_cascada', true)
                ->where('factura_id', $movimiento->factura_id)
                ->sum('monto');
            $montoTotalAReactivar = round((float) $movimiento->monto + $montoHijosCascada, 2);
            if (Factura::superaMonto($montoTotalAReactivar, (float) $movimiento->factura->saldo_pendiente)) {
                return 'No se puede reactivar: el pago superaría el saldo pendiente de la factura '.$movimiento->factura->numero_factura.'.';
            }
        }

        if ($movimiento->parent_id && $movimiento->parent && $movimiento->parent->anulado) {
            return 'No se puede reactivar un abono cuyo movimiento original está anulado.';
        }

        if ($movimiento->abono_id && ($abono = Abono::find($movimiento->abono_id))) {
            $orden = $abono->mantenimiento ?? $abono->electronica;
            if ($orden && $orden->anulado) {
                return 'No se puede reactivar: la orden '.$orden->id_orden.' está anulada. Reactive primero la orden.';
            }
            if ($orden && Factura::superaMonto((float) $abono->monto, (float) $orden->saldo_pendiente)) {
                return 'No se puede reactivar: el pago superaría el saldo pendiente de la orden.';
            }
        }

        return null;
    }

    private function sincronizarFacturaRelacionada(MovimientoCaja $movimiento): void
    {
        if ($movimiento->factura_id && $movimiento->factura) {
            $movimiento->factura->recalcularPagos();

            return;
        }

        if ($movimiento->parent_id && $movimiento->parent?->factura_id && $movimiento->parent->factura) {
            $movimiento->parent->factura->recalcularPagos();

            return;
        }

        // Sin vínculo por texto (M-01/M-02): una descripción que mencione "#VT-n" no paga ni
        // modifica ninguna factura; el vínculo es solo factura_id / parent_id.
    }

    /**
     * Los conceptos del sistema (abonos de órdenes, ventas y compras) solo los usa el propio
     * sistema: un movimiento manual con «Abono Mantenimiento» aparecía como abono de una
     * orden sin estar ligado a ninguna, y descuadraba los reportes por concepto.
     *
     * @param  array<string, mixed>  $validated
     */
    private function conceptoReservado(array $validated): ?string
    {
        $nombre = ! empty($validated['nuevo_concepto'])
            ? trim((string) $validated['nuevo_concepto'])
            : ConceptoCaja::whereKey($validated['concepto_id'] ?? 0)->value('nombre');

        if ($nombre !== null && in_array($nombre, ConceptoCaja::DEL_SISTEMA, true)) {
            return "El concepto «{$nombre}» lo registra el sistema automáticamente (desde órdenes, ventas o compras). Elija otro concepto.";
        }

        return null;
    }

    /**
     * Registra una apertura manual auditable del cajón monedero POS y devuelve la URL
     * del comprobante térmico (80mm) que dispara el pulso RJ11 vía driver de impresora.
     */
    public function abrirCajon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'motivo' => 'required|string|min:3|max:200',
        ], [
            'motivo.required' => 'Indique el motivo de la apertura del cajón.',
            'motivo.min' => 'El motivo debe tener al menos 3 caracteres.',
        ]);

        $motivo = trim($validated['motivo']);
        $usuario = auth()->user();

        Evento::registrar(
            'apertura_cajon',
            null,
            null,
            [
                'Motivo' => $motivo,
                'Usuario' => $usuario?->name ?? 'Sistema',
                'Rol' => $usuario?->role ?? 'N/D',
            ],
            "Apertura manual de cajón POS solicitada por {$usuario?->name}. Motivo: {$motivo}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Apertura de cajón registrada en auditoría.',
            'ticket_url' => route('caja.abrir-cajon.ticket', ['motivo' => $motivo]),
        ]);
    }

    /**
     * Comprobante térmico compacto (80mm) para activar el pulso RJ11 del cajón POS.
     */
    public function ticketCajon(Request $request)
    {
        $motivo = mb_substr(trim((string) $request->query('motivo', 'Apertura manual')), 0, 200);
        $empresa = Configuracion::getGlobal();
        $usuario = auth()->user();

        return view('caja.cajon_ticket', compact('motivo', 'empresa', 'usuario'));
    }
}
