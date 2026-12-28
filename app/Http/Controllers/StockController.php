<?php

namespace App\Http\Controllers;

use App\Exports\StocksExport;
use App\Models\BajaStock;
use App\Models\CategoriaStock;
use App\Models\Configuracion;
use App\Models\Evento;
use App\Models\Factura;
use App\Models\FacturaItem;
use App\Models\Proveedor;
use App\Models\Stock;
use App\Services\AnulacionService;
use App\Services\StockService;
use App\Support\CodigoBarras;
use App\Support\Esquema;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class StockController extends Controller
{
    public function index(Request $request)
    {
        if ($request->has('locate')) {
            $id = $request->locate;
            $position = Stock::where('id', '>=', $id)->count();
            $page = ceil($position / 10) ?: 1;

            return redirect()->route('stocks.index', ['page' => $page])->withFragment('stock-'.$id);
        }

        $query = Stock::with('proveedor');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('producto', 'like', "%{$search}%")
                    ->orWhere('codigo', 'like', "%{$search}%")
                    ->orWhere('categoria', 'like', "%{$search}%")
                    ->orWhereHas('proveedor', function ($q2) use ($search) {
                        $q2->where('nombre_razon_social', 'like', "%{$search}%");
                    });
            });
        }

        $stocks = $query->orderBy('id', 'desc')->paginate(10);

        return view('stocks.index', compact('stocks'));
    }

    public function create()
    {
        if (auth()->user()->role === 'invitado') {
            return redirect()->route('stocks.index')->with('error', 'No tienes permisos para crear.');
        }
        $proveedores = Proveedor::all();

        return view('stocks.create', compact('proveedores'));
    }

    public function store(Request $request)
    {
        if (auth()->user()->role === 'invitado') {
            return redirect()->route('stocks.index')->with('error', 'No tienes permisos para crear.');
        }

        $validated = $request->validate([
            'codigo' => 'required|string|max:50|unique:stocks,codigo',
            'producto' => 'required|string|max:80',
            'categoria' => 'required|string|max:50',
            'subcategoria' => 'required|string|max:50',
            'cantidad' => 'required|integer|min:0',
            'stock_minimo' => 'nullable|integer|min:0|max:100000',
            'proveedor_id' => 'required|integer|exists:proveedores,id',
            'precio_compra' => 'required|numeric|min:0|decimal:0,2',
            'utilidad' => 'required|numeric|min:0|max:100',
            'precio_venta' => 'nullable|numeric|min:0|decimal:0,2',
            'precio_tecnico' => 'nullable|numeric|min:0|decimal:0,2',
            'photo' => 'nullable|file|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'photo.mimes' => 'La imagen debe ser un archivo en formato PNG, JPG, JPEG o WEBP.',
            'photo.max' => 'La imagen no debe superar los 5 MB de tamaño.',
        ]);

        $precios = $this->resolverPrecios($validated);
        if (is_string($precios)) {
            return back()->withErrors(['precio_venta' => $precios])->withInput();
        }
        $validated = $precios;
        if (! Esquema::tiene('stocks', 'stock_minimo')) {
            unset($validated['stock_minimo']);
        }

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('stocks', 'public');
        }

        Stock::create($validated);

        return redirect()->route('stocks.index')->with('success', 'Producto agregado al inventario exitosamente.');
    }

    /**
     * Precios de lista del producto: ninguno puede quedar por debajo del costo. Antes se
     * aceptaba un precio de venta de $1 para un producto de $10.000 y la ficha seguía
     * mostrando "+50 %". Los precios vacíos los calcula el modelo (venta: costo + utilidad;
     * técnico: costo + la mitad de la utilidad); aquí se aplica la misma regla para validar.
     * Las rebajas puntuales se hacen en la venta, que avisa del margen negativo.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>|string los datos con los precios, o el mensaje de error
     */
    private function resolverPrecios(array $validated): array|string
    {
        $costo = (float) $validated['precio_compra'];
        $utilidad = (float) $validated['utilidad'];
        $venta = (float) ($validated['precio_venta'] ?? 0);
        $tecnico = (float) ($validated['precio_tecnico'] ?? 0);

        if ($venta <= 0) {
            $venta = round($costo * (1 + $utilidad / 100), 2);
        }
        if ($tecnico <= 0) {
            $tecnico = round($costo * (1 + ($utilidad / 2) / 100), 2);
        }

        $fmt = fn (float $v) => '$ '.number_format($v, 0, ',', '.');
        if (Factura::superaMonto($costo, $venta)) {
            return "El precio de venta ({$fmt($venta)}) no puede ser menor que el precio de compra ({$fmt($costo)}).";
        }
        if (Factura::superaMonto($costo, $tecnico)) {
            return "El precio para técnico ({$fmt($tecnico)}) no puede ser menor que el precio de compra ({$fmt($costo)}).";
        }

        $validated['precio_venta'] = $venta;
        $validated['precio_tecnico'] = $tecnico;

        return $validated;
    }

    public function edit(Stock $stock)
    {
        if (auth()->user()->role === 'invitado') {
            return redirect()->route('stocks.index')->with('error', 'No tienes permisos para editar.');
        }

        if (! $stock->active) {
            return redirect()->route('stocks.index')->with('error', 'Por seguridad, no se puede editar un producto que se encuentra anulado (inactivo).');
        }

        $proveedores = Proveedor::all();

        return view('stocks.edit', compact('stock', 'proveedores'));
    }

    public function update(Request $request, Stock $stock)
    {
        if (auth()->user()->role === 'invitado') {
            return redirect()->route('stocks.index')->with('error', 'No tienes permisos para actualizar.');
        }

        if (! $stock->active) {
            return redirect()->route('stocks.index')->with('error', 'Por seguridad, no se puede editar un producto que se encuentra anulado (inactivo).');
        }

        $validated = $request->validate([
            'codigo' => 'required|string|max:50|unique:stocks,codigo,'.$stock->id,
            'producto' => 'required|string|max:80',
            'categoria' => 'required|string|max:50',
            'subcategoria' => 'required|string|max:50',
            'cantidad' => 'required|integer|min:0',
            'stock_minimo' => 'nullable|integer|min:0|max:100000',
            'proveedor_id' => 'required|integer|exists:proveedores,id',
            'precio_compra' => 'required|numeric|min:0|decimal:0,2',
            'utilidad' => 'required|numeric|min:0|max:100',
            'precio_venta' => 'nullable|numeric|min:0|decimal:0,2',
            'precio_tecnico' => 'nullable|numeric|min:0|decimal:0,2',
            'photo' => 'nullable|file|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_photo' => 'nullable|in:0,1,true,false',
        ], [
            'photo.mimes' => 'La imagen debe ser un archivo en formato PNG, JPG, JPEG o WEBP.',
            'photo.max' => 'La imagen no debe superar los 5 MB de tamaño.',
        ]);

        if (! Esquema::tiene('stocks', 'stock_minimo')) {
            unset($validated['stock_minimo']);
        }

        // Regla del taller: un técnico solo puede ajustar existencias o precios/margen
        // con la contraseña de un administrador (evita ocultar faltantes o alterar tarifas).
        $cambioCantidad = (int) $validated['cantidad'] !== (int) $stock->cantidad;
        $cambioPrecio = round((float) $validated['precio_compra'], 2) !== round((float) $stock->precio_compra, 2)
            || (isset($validated['precio_venta']) && $validated['precio_venta'] !== '' && round((float) $validated['precio_venta'], 2) !== round((float) $stock->precio_venta, 2))
            || (isset($validated['precio_tecnico']) && $validated['precio_tecnico'] !== '' && round((float) $validated['precio_tecnico'], 2) !== round((float) ($stock->precio_tecnico ?? 0), 2))
            || (isset($validated['utilidad']) && $validated['utilidad'] !== '' && round((float) $validated['utilidad'], 2) !== round((float) ($stock->utilidad ?? 0), 2));

        if (auth()->user()->isTecnico() && ($cambioCantidad || $cambioPrecio)) {
            if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
                return back()->withErrors(['admin_password' => $error])->withInput();
            }
        }

        // La foto anterior solo se borra después de guardar con éxito; si la transacción
        // falla se elimina la nueva y el producto conserva su foto.
        $fotoAnterior = $stock->photo;
        $fotoNueva = null;
        $quitarFoto = false;
        if ($request->hasFile('photo')) {
            $fotoNueva = $request->file('photo')->store('stocks', 'public');
            $validated['photo'] = $fotoNueva;
        } elseif ($request->boolean('remove_photo') || $request->input('remove_photo') === '1') {
            $validated['photo'] = null;
            $quitarFoto = true;
        }

        unset($validated['remove_photo']);

        $precios = $this->resolverPrecios($validated);
        if (is_string($precios)) {
            if ($fotoNueva) {
                Storage::disk('public')->delete($fotoNueva);
            }

            return back()->withErrors(['precio_venta' => $precios])->withInput();
        }
        $validated = $precios;

        try {
            DB::transaction(function () use ($stock, $validated, $request) {
                /** @var Stock $lockedStock */
                $lockedStock = Stock::where('id', $stock->id)->lockForUpdate()->firstOrFail();

                if (! $lockedStock->active) {
                    throw new \DomainException('Por seguridad, no se puede editar un producto que se encuentra anulado (inactivo).');
                }

                $nuevaCantidad = (int) $validated['cantidad'];
                $cantidadActual = (int) $lockedStock->cantidad;

                // Detección de colisión concurrente: si el cliente cargó la vista con un saldo previo
                // y solicitó una reducción mayor a la disponible actualmente en la base de datos
                if ($request->filled('cantidad_original')) {
                    $cantidadOriginal = (int) $request->input('cantidad_original');
                    if ($nuevaCantidad < $cantidadOriginal) {
                        $reduccionIntentada = $cantidadOriginal - $nuevaCantidad;
                        if ($reduccionIntentada > $cantidadActual) {
                            throw new \DomainException("El stock disponible cambió concurrentemente a {$cantidadActual} unidad(es). No es posible reducir {$reduccionIntentada} unidades.");
                        }
                    }
                }

                // La diferencia real aplicada al inventario SIEMPRE tiene como base la cantidad actual en BD (A3),
                // asegurando que la cantidad final en el inventario sea exactamente $nuevaCantidad y nunca se
                // sumen existencias fantasma por campos manipulados.
                $diff = $nuevaCantidad - $cantidadActual;

                // Actualizar atributos generales excluyendo cantidad si varió para procesarla vía StockService
                $attrs = $validated;
                unset($attrs['cantidad']);
                $lockedStock->update($attrs);

                if ($diff > 0) {
                    app(StockService::class)->entrada($lockedStock, $diff);
                } elseif ($diff < 0) {
                    app(StockService::class)->salida($lockedStock, abs($diff));
                }
            });

            if (($fotoNueva || $quitarFoto) && $fotoAnterior && Storage::disk('public')->exists($fotoAnterior)) {
                Storage::disk('public')->delete($fotoAnterior);
            }

            return redirect()->route('stocks.index')->with('success', 'Producto actualizado exitosamente.');
        } catch (\DomainException $e) {
            if ($fotoNueva) {
                Storage::disk('public')->delete($fotoNueva);
            }

            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function reportes(Request $request)
    {
        $query = Stock::with('proveedor');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('producto', 'like', "%{$search}%")
                    ->orWhere('codigo', 'like', "%{$search}%")
                    ->orWhereHas('proveedor', function ($q2) use ($search) {
                        $q2->where('nombre_razon_social', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('proveedor_id') && $request->proveedor_id !== 'todos') {
            $query->where('proveedor_id', $request->proveedor_id);
        }

        if ($request->filled('categoria') && $request->categoria !== 'todos') {
            $query->where('categoria', $request->categoria);
        }

        if ($request->filled('subcategoria') && $request->subcategoria !== 'todos') {
            $query->where('subcategoria', $request->subcategoria);
        }

        if ($request->filled('desde')) {
            $query->whereDesdeDia('created_at', $request->desde);
        }
        if ($request->filled('hasta')) {
            $query->whereHastaDia('created_at', $request->hasta);
        }

        if ($request->filled('min_costo')) {
            $col = in_array($request->price_type, ['precio_venta', 'precio_tecnico']) ? $request->price_type : 'precio_compra';
            $query->where($col, '>=', $request->min_costo);
        }

        if ($request->filled('max_costo')) {
            $col = in_array($request->price_type, ['precio_venta', 'precio_tecnico']) ? $request->price_type : 'precio_compra';
            $query->where($col, '<=', $request->max_costo);
        }

        // Por defecto solo activos; el filtro de estado permite ver inactivos o todos
        // (antes el filtro base fijo hacía que «inactivo» devolviera siempre vacío).
        if (! $request->filled('estado')) {
            $query->where('active', true);
        } elseif ($request->estado !== 'todos') {
            $query->where('active', $request->estado === 'activo' ? 1 : 0);
        }

        // Exportar PDF
        // X-04: valor del inventario = cantidad × precio sobre toda la consulta filtrada,
        // el mismo cálculo en pantalla, PDF y Excel.
        $totales = [
            'registros' => (clone $query)->count(),
            'cantidad' => (int) (clone $query)->sum('cantidad'),
            'valor_compra' => (float) (clone $query)->sum(DB::raw('cantidad * precio_compra')),
            'valor_venta' => (float) (clone $query)->sum(DB::raw('cantidad * precio_venta')),
            'valor_tecnico' => (float) (clone $query)->sum(DB::raw('cantidad * COALESCE(precio_tecnico, 0)')),
        ];

        if ($limite = $this->limiteExportacion($totales['registros'], $request->export)) {
            return $limite;
        }

        if ($request->has('export') && $request->export === 'pdf') {
            $stocks = (clone $query)->orderBy('id', 'desc')->get(); // X-20: mismo orden que la pantalla
            $pdf = Pdf::loadView('stocks.pdf_reportes', compact('stocks', 'totales'))
                ->setPaper('a4', 'portrait');

            return $pdf->download('Reporte_Inventario_'.date('Ymd_Hi').'.pdf');
        }

        // Exportar Excel
        if ($request->has('export') && $request->export === 'excel') {
            $stocks = (clone $query)->orderBy('id', 'desc')->get(); // X-20: mismo orden que la pantalla

            return Excel::download(
                new StocksExport($stocks),
                'Reporte_Inventario_'.date('Ymd_Hi').'.xlsx'
            );
        }

        $stocks = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();
        $categorias = CategoriaStock::where('tipo', 'categoria')->pluck('nombre')->merge(Stock::select('categoria')->whereNotNull('categoria')->where('categoria', '!=', '')->distinct()->pluck('categoria'))->unique();

        $subcategorias = CategoriaStock::where('tipo', 'subcategoria')->pluck('nombre')->merge(Stock::select('subcategoria')->whereNotNull('subcategoria')->where('subcategoria', '!=', '')->distinct()->pluck('subcategoria'))->unique();

        $proveedores = Proveedor::where('active', 1)->orderBy('nombre_razon_social')->get();

        return view('stocks.reportes', compact('stocks', 'totales', 'categorias', 'subcategorias', 'proveedores'));
    }

    public function show(Stock $stock)
    {
        $historial = FacturaItem::with('factura.facturable', 'factura.user')
            ->where('stock_id', $stock->id)
            ->get()
            ->sortByDesc(function ($item) {
                return $item->factura->fecha ?? $item->created_at;
            });

        // Obtiene explícitamente la relación proveedor para evitar que la columna 'proveedor' la enmascare
        $proveedor = $stock->proveedor()->first();
        $bajas = $stock->bajas()->with('user')->get();

        // B-23: el kardex incluye el uso como repuesto en órdenes y los ajustes manuales de
        // existencias; antes esas unidades "desaparecían" de la ficha.
        $repuestos = collect([
            ['tabla' => 'mantenimiento_stock', 'orden' => 'mantenimientos', 'fk' => 'mantenimiento_id', 'ruta' => 'mantenimientos.show'],
            ['tabla' => 'electronica_stock', 'orden' => 'electronicas', 'fk' => 'electronica_id', 'ruta' => 'electronicas.show'],
        ])->flatMap(fn ($t) => DB::table($t['tabla'].' as p')
            ->join($t['orden'].' as o', 'o.id', '=', 'p.'.$t['fk'])
            ->where('p.stock_id', $stock->id)
            ->get(['o.id', 'o.id_orden', 'o.estado', 'o.anulado', 'p.cantidad', 'p.precio_unitario', 'p.created_at', 'p.updated_at'])
            ->map(fn ($r) => (object) [
                'orden' => $r->id_orden,
                'url' => route($t['ruta'], $r->id),
                'estado' => $r->anulado ? 'anulada' : $r->estado,
                'cantidad' => (int) $r->cantidad,
                'precio_unitario' => (float) $r->precio_unitario,
                'fecha' => $r->updated_at ?? $r->created_at,
            ]))
            ->sortByDesc('fecha')->values();

        $ajustes = Evento::with('user:id,name')
            ->where('modelo_tipo', Stock::class)->where('modelo_id', $stock->id)
            ->where('accion', 'actualizado')
            ->orderByDesc('id')->limit(50)->get()
            ->filter(fn ($e) => is_array($e->valores_nuevos) && array_key_exists('cantidad', $e->valores_nuevos))
            ->values();

        return view('stocks.show', compact('stock', 'historial', 'proveedor', 'bajas', 'repuestos', 'ajustes'));
    }

    public function print(Stock $stock)
    {
        $proveedor = $stock->proveedor()->first();
        $pdf = Pdf::loadView('stocks.print', compact('stock', 'proveedor'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('ficha_stock_'.($stock->codigo ?? $stock->id).'.pdf');
    }

    public function anular(Request $request, Stock $stock)
    {
        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return redirect()->back()->with('error', $error)->withInput();
        }

        // B-09: bloqueo de fila e intención explícita ("anular" / "reactivar"): un doble
        // clic ya no revierte la primera acción.
        $resultado = DB::transaction(function () use ($request, $stock) {
            $stock = Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $esAnulacion = (bool) $stock->active;
            if ($error = app(AnulacionService::class)->verificarIntencion($request, $esAnulacion)) {
                return ['error' => $error];
            }
            $stock->active = ! $esAnulacion;
            $stock->save();

            return ['activo' => $stock->active];
        });
        if (isset($resultado['error'])) {
            return redirect()->back()->with('error', $resultado['error']);
        }

        $action = $resultado['activo'] ? 'reactivado' : 'desactivado (anulado)';

        return redirect()->back()->with('success', "El producto ha sido {$action} exitosamente.");
    }

    public function darDeBaja(Request $request, Stock $stock, StockService $stockService)
    {
        if (! $stock->exists && $request->route('stock')) {
            $stock = Stock::findOrFail($request->route('stock'));
        }

        if (! $stock->active) {
            return redirect()->back()->with('error', 'No se pueden dar de baja unidades de un producto que se encuentra anulado (inactivo).')->withInput();
        }

        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return redirect()->back()->with('error', $error)->withInput();
        }

        $validated = $request->validate([
            'cantidad' => 'required|integer|min:1|max:'.max(1, $stock->cantidad),
            'motivo' => 'required|string|in:defectuoso_fabrica,dano_taller,obsoleto,perdida_merma,otro',
            'observacion' => 'nullable|string|max:500',
        ], [
            'cantidad.max' => "No puedes dar de baja más de {$stock->cantidad} unidades disponibles.",
            'motivo.required' => 'Debes seleccionar el motivo de la baja.',
        ]);

        try {
            $baja = $stockService->darDeBaja(
                $stock,
                (int) $validated['cantidad'],
                $validated['motivo'],
                $validated['observacion'] ?? null,
                auth()->id()
            );

            $perdidaFmt = number_format($baja->costo_total_perdida, 0, ',', '.');

            return redirect()->back()->with('success', "Se dieron de baja {$baja->cantidad} unidad(es) de '{$stock->producto}'. Pérdida registrada: \${$perdidaFmt}.");
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (\Throwable $e) {
            Log::error('Error en baja de stock: '.$e->getMessage());

            return redirect()->back()->with('error', 'Error al procesar la baja de stock. Intente nuevamente.')->withInput();
        }
    }

    public function revertirBaja(Request $request, BajaStock $bajaStock, StockService $stockService)
    {
        if (! $bajaStock->exists && $request->route('bajaStock')) {
            $bajaStock = BajaStock::findOrFail($request->route('bajaStock'));
        }

        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return redirect()->back()->with('error', $error)->withInput();
        }

        $stock = $bajaStock->stock;
        $cantidad = $bajaStock->cantidad;
        $producto = $stock ? $stock->producto : 'producto';

        try {
            $stockService->revertirBaja($bajaStock);

            return redirect()->back()->with('success', "Se revirtió la baja exitosamente: se reintegraron {$cantidad} unidad(es) al inventario de '{$producto}'.");
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Error al revertir baja de stock: '.$e->getMessage());

            return redirect()->back()->with('error', 'Error al revertir la baja. Intente nuevamente.');
        }
    }

    /**
     * Busca un producto activo por su código de barras exacto (para pistola USB/BT y cámara).
     */
    public function buscarPorCodigo(Request $request): JsonResponse
    {
        $codigo = trim((string) $request->query('codigo', ''));
        if ($codigo === '' || mb_strlen($codigo) > 100) {
            return response()->json([
                'found' => false,
                'message' => 'Debe proporcionar un código de barras válido.',
            ], 422);
        }

        $stock = Stock::activos()
            ->where(function ($q) use ($codigo) {
                $q->where('codigo', $codigo)
                    ->orWhereRaw('LOWER(codigo) = ?', [mb_strtolower($codigo)]);
            })
            ->first();

        if (! $stock) {
            return response()->json([
                'found' => false,
                'message' => "No se encontró ningún producto activo con el código «{$codigo}».",
            ], 404);
        }

        return response()->json([
            'found' => true,
            'stock' => [
                'id' => $stock->id,
                'codigo' => $stock->codigo,
                'producto' => $stock->producto,
                'categoria' => $stock->categoria,
                'subcategoria' => $stock->subcategoria,
                'cantidad' => (int) $stock->cantidad,
                'precio_compra' => (float) $stock->precio_compra,
                'precio_venta' => (float) $stock->precio_venta,
                'precio_tecnico' => (float) ($stock->precio_tecnico > 0 ? $stock->precio_tecnico : $stock->precio_venta),
                'utilidad' => (float) ($stock->utilidad ?? 0),
            ],
        ]);
    }

    /**
     * Genera etiqueta imprimible con código de barras Code 128B (POS 80mm o A4).
     */
    public function etiqueta(Stock $stock, Request $request)
    {
        $codigo = CodigoBarras::normalizar((string) ($stock->codigo ?: 'STK-'.$stock->id));
        if ($codigo === '') {
            $codigo = 'STK-'.$stock->id;
        }

        $copias = max(1, min(40, (int) $request->query('copias', 1)));
        $formato = $request->query('formato', 'pos') === 'a4' ? 'a4' : 'pos';
        $svg = CodigoBarras::svg($codigo, $formato === 'pos' ? 46 : 42, 2, 8);
        $empresa = Configuracion::getGlobal();

        return view('stocks.etiqueta', compact('stock', 'codigo', 'copias', 'formato', 'svg', 'empresa'));
    }
}
