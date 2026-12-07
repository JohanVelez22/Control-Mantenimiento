<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ConceptoCaja;
use App\Models\Factura;
use App\Models\MovimientoCaja;
use App\Models\Proveedor;
use App\Models\Stock;
use App\Models\User;
use App\Services\EfectivoCaja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

/**
 * Simulación aleatoria (reproducible por semilla) de un día de trabajo: ventas, compras, abonos,
 * ingresos y egresos manuales, anulaciones y reactivaciones, con montos con y sin centavos,
 * pagos de más y ventas sin existencias. Las operaciones que el sistema rechaza también cuentan:
 * lo que se verifica es que, después de CADA paso, los números sigan cuadrando.
 *
 *   I1. Factura no anulada: total_pagado = Σ movimientos de caja activos ligados a ella,
 *       y estado = pendiente_pago ⇔ total_pagado < total_documento.
 *   I2. Factura anulada: total_pagado = 0 y ningún movimiento ligado activo.
 *   I3. Existencias = inicial + Σ compras activas − Σ ventas activas, y nunca negativas.
 *   I4. Nunca se cobra o paga más que el total del documento.
 *   I5. Efectivo de la caja = Σ ingresos en efectivo activos − Σ egresos en efectivo activos,
 *       y es el mismo que usa el sistema (EfectivoCaja) para autorizar salidas.
 *   I6. Ninguna operación que baje el efectivo lo deja en negativo (salidas, anulaciones de
 *       ingresos, reactivaciones de egresos).
 */
class SimulacionAleatoriaOperacionTest extends TestCase
{
    use RefreshDatabase;

    private const PASOS = 120;

    private const BASE_CAJA = 20000;

    /** @var array<int, int> */
    private array $inicial = [];

    /** @var list<Stock> */
    private array $productos = [];

    /** @var list<Cliente> */
    private array $clientes = [];

    private Proveedor $proveedor;

    private ConceptoCaja $concepto;

    private string $hoy;

    /** Generador propio: no comparte la secuencia con nada de la aplicación ni de Faker. */
    private Randomizer $azar;

    /** @return array<string, array{int}> */
    public static function semillas(): array
    {
        return collect(range(1, 8))->mapWithKeys(fn ($n) => ['semilla '.$n => [$n]])->all();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(10, 0));
        $this->hoy = now()->toDateString();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true, 'must_change_password' => false]));
        $this->registrarEfectivoEnCaja(self::BASE_CAJA);

        foreach ([['RAM-8', 'Memoria RAM 8GB', 6, 80000, 120000], ['CRG-65', 'Cargador 65W', 4, 35000.5, 59900.75], ['PST-T', 'Pasta térmica', 10, 4500, 9999.99]] as [$codigo, $nombre, $cantidad, $costo, $venta]) {
            $stock = Stock::create([
                'codigo' => $codigo, 'producto' => $nombre, 'categoria' => 'Repuestos', 'cantidad' => $cantidad,
                'precio_compra' => $costo, 'utilidad' => 40, 'precio_venta' => $venta, 'active' => true,
            ]);
            $this->productos[] = $stock;
            $this->inicial[$stock->id] = $cantidad;
        }
        $this->clientes = Cliente::factory()->count(3)->create()->all();
        $this->proveedor = Proveedor::create([
            'tipo_entidad' => 'empresa', 'tipo_identificacion' => 'nit', 'identificacion' => '901222333',
            'nombre_razon_social' => 'Distribuidora Andina', 'telefono' => '3015550000', 'active' => true,
        ]);
        $this->concepto = ConceptoCaja::firstOrCreate(['nombre' => 'Gastos varios']);
    }

    #[DataProvider('semillas')]
    public function test_los_numeros_cuadran_despues_de_cada_operacion(int $semilla): void
    {
        $this->azar = new Randomizer(new Mt19937($semilla));
        $hechas = [];

        for ($paso = 1; $paso <= self::PASOS; $paso++) {
            $antes = $this->efectivoIndependiente();
            $operacion = $this->operacionAleatoria();
            $hechas[$operacion] = ($hechas[$operacion] ?? 0) + 1;
            $this->verificar("semilla {$semilla}, paso {$paso} ({$operacion})", $antes);
        }

        // La simulación debe haber pasado por todos los caminos, no solo por los fáciles.
        foreach (['venta', 'compra', 'abono', 'egreso', 'ingreso', 'anular_factura', 'reactivar_factura', 'anular_movimiento'] as $tipo) {
            $this->assertArrayHasKey($tipo, $hechas, "La semilla {$semilla} nunca ejecutó «{$tipo}»");
        }

        // …y el sistema debe haber aceptado operaciones reales de cada clase, no solo rechazarlas.
        $this->assertGreaterThan(0, Factura::where('tipo_movimiento', 'venta')->count(), 'ventas aceptadas');
        $this->assertGreaterThan(0, Factura::where('tipo_movimiento', 'compra')->count(), 'compras aceptadas');
        $this->assertGreaterThan(0, MovimientoCaja::whereNotNull('parent_id')->count(), 'abonos aceptados');
        $this->assertGreaterThan(0, MovimientoCaja::whereNull('factura_id')->where('concepto_id', $this->concepto->id)->count(), 'movimientos manuales aceptados');
        $this->assertGreaterThan(0, MovimientoCaja::where('anulado', true)->count(), 'anulaciones aceptadas');
    }

    private function monto(int $min, int $max): float
    {
        $valor = $this->azar->getInt($min, $max);

        // Una de cada tres veces con centavos, para ejercitar el redondeo.
        return $this->azar->getInt(0, 2) === 0 ? $valor + $this->azar->getInt(1, 99) / 100 : (float) $valor;
    }

    /**
     * Elige un registro al azar con el generador de la prueba (no con RANDOM() de la base), para que cada semilla
     * repita exactamente la misma secuencia y un fallo se pueda reproducir.
     *
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<T>  $consulta
     * @return T|null
     */
    private function elegir($consulta)
    {
        $ids = $consulta->orderBy('id')->pluck('id');

        return $ids->isEmpty() ? null : $consulta->getModel()->newQuery()->find($ids[$this->azar->getInt(0, $ids->count() - 1)]);
    }

    private function medioDePago(): string
    {
        return $this->azar->getInt(0, 2) === 0 ? 'consignacion' : 'efectivo';
    }

    /** Ejecuta una operación al azar y devuelve su nombre. */
    private function operacionAleatoria(): string
    {
        $dado = $this->azar->getInt(1, 100);

        if ($dado <= 25) {
            $producto = $this->productos[$this->azar->pickArrayKeys($this->productos, 1)[0]];
            $cantidad = $this->azar->getInt(1, 4);
            $precio = $this->monto(5000, 150000);
            $total = round($cantidad * $precio, 2);
            $pagado = match ($this->azar->getInt(0, 3)) {
                0 => 0, 1 => $total, 2 => round($total + 1000, 2), default => round($total * $this->azar->getInt(10, 90) / 100, 2),
            };
            $this->post(route('inventario.venta.store'), [
                'facturable_global' => 'Cliente:'.$this->clientes[$this->azar->pickArrayKeys($this->clientes, 1)[0]]->id, 'fecha' => $this->hoy,
                'total_pagado' => $pagado, 'tipo_pago' => $this->medioDePago(),
                'items' => [['stock_id' => $producto->id, 'cantidad' => $cantidad, 'precio_unitario' => $precio]],
            ]);

            return 'venta';
        }

        if ($dado <= 40) {
            $producto = $this->productos[$this->azar->pickArrayKeys($this->productos, 1)[0]];
            $cantidad = $this->azar->getInt(1, 5);
            $precio = $this->monto(3000, 90000);
            $total = round($cantidad * $precio, 2);
            $pagado = match ($this->azar->getInt(0, 2)) {
                0 => 0, 1 => $total, default => round($total * $this->azar->getInt(10, 90) / 100, 2),
            };
            $this->post(route('inventario.compra.store'), [
                'facturable_global' => 'Proveedor:'.$this->proveedor->id, 'fecha' => $this->hoy,
                'total_pagado' => $pagado, 'tipo_pago' => $this->medioDePago(),
                'items' => [['stock_id' => $producto->id, 'cantidad' => $cantidad, 'precio_unitario' => $precio]],
            ]);

            return 'compra';
        }

        if ($dado <= 58) {
            $factura = $this->elegir(Factura::where('estado', 'pendiente_pago'));
            $raiz = $factura ? MovimientoCaja::where('factura_id', $factura->id)->whereNull('parent_id')->first() : null;
            if (! $raiz) {
                return 'abono_sin_pendientes';
            }
            $saldo = (float) $factura->total_documento - (float) $factura->total_pagado;
            $monto = $this->azar->getInt(0, 4) === 0 ? round($saldo + 0.01, 2) : max(0.01, round($saldo * $this->azar->getInt(20, 100) / 100, 2));
            $this->post(route('caja.abonos.store', $raiz), ['monto_abono' => $monto, 'fecha' => $this->hoy, 'tipo_pago' => $this->medioDePago()]);

            return 'abono';
        }

        if ($dado <= 70) {
            $tipo = $this->azar->getInt(0, 1) ? 'egreso' : 'ingreso';
            $this->post(route('caja.store'), [
                'persona' => 'Prueba Simulada', 'fecha' => $this->hoy, 'concepto_id' => $this->concepto->id,
                'tipo_movimiento' => $tipo, 'tipo_pago' => $this->medioDePago(),
                'monto' => $tipo === 'egreso' ? $this->monto(1000, 250000) : $this->monto(1000, 80000),
                'descripcion' => 'Movimiento de la simulación',
            ]);

            return $tipo;
        }

        if ($dado <= 82) {
            $factura = $this->elegir(Factura::where('estado', '!=', 'anulada'));
            if (! $factura) {
                return 'anular_factura_sin_facturas';
            }
            $this->post(route('inventario.facturas.anular', $factura), ['motivo' => 'Simulación de anulación', 'accion' => 'anular']);

            return 'anular_factura';
        }

        if ($dado <= 90) {
            $factura = $this->elegir(Factura::where('estado', 'anulada'));
            if (! $factura) {
                return 'reactivar_factura_sin_anuladas';
            }
            $this->post(route('inventario.facturas.anular', $factura), ['motivo' => 'Simulación de reactivación', 'accion' => 'reactivar']);

            return 'reactivar_factura';
        }

        $movimiento = $this->elegir(MovimientoCaja::where('id', '>', 1));
        if (! $movimiento) {
            return 'anular_movimiento_sin_movimientos';
        }
        $accion = $movimiento->anulado ? 'reactivar' : 'anular';
        $this->post(route('caja.anular', $movimiento), ['motivo' => 'Simulación de anulación', 'accion' => $accion]);

        return 'anular_movimiento';
    }

    private function efectivoIndependiente(): float
    {
        $activos = MovimientoCaja::where('estado', 'activo')->where('anulado', false)->where('tipo_pago', 'efectivo')->get();

        return round((float) $activos->where('tipo_movimiento', 'ingreso')->sum('monto') - (float) $activos->where('tipo_movimiento', 'egreso')->sum('monto'), 2);
    }

    private function verificar(string $paso, float $efectivoAntes): void
    {
        foreach (Factura::all() as $f) {
            $raices = MovimientoCaja::where('factura_id', $f->id)->pluck('id');
            $activos = MovimientoCaja::where(fn ($q) => $q->where('factura_id', $f->id)->orWhereIn('parent_id', $raices))
                ->where('anulado', false)->where('estado', 'activo')->get();

            if ($f->estado === 'anulada') {
                $this->assertEqualsWithDelta(0, (float) $f->total_pagado, 0.001, "[{$paso}] I2 total_pagado {$f->numero_factura}");
                $this->assertCount(0, $activos, "[{$paso}] I2 movimientos activos en {$f->numero_factura}");

                continue;
            }

            $this->assertEqualsWithDelta((float) $activos->sum('monto'), (float) $f->total_pagado, 0.001, "[{$paso}] I1 pagado {$f->numero_factura}");
            $this->assertLessThanOrEqual((float) $f->total_documento + 0.001, (float) $f->total_pagado, "[{$paso}] I4 {$f->numero_factura}");
            $pendiente = (float) $f->total_documento - (float) $f->total_pagado > 0.001;
            $this->assertSame($pendiente ? 'pendiente_pago' : 'emitida', $f->estado, "[{$paso}] I1 estado {$f->numero_factura}");
        }

        $facturas = Factura::where('estado', '!=', 'anulada')->with('items')->get();
        foreach ($this->productos as $producto) {
            $neto = 0;
            foreach ($facturas as $f) {
                $cantidad = (int) $f->items->where('stock_id', $producto->id)->sum('cantidad');
                $neto += $f->tipo_movimiento === 'compra' ? $cantidad : -$cantidad;
            }
            $actual = (int) $producto->fresh()->cantidad;
            $this->assertSame($this->inicial[$producto->id] + $neto, $actual, "[{$paso}] I3 existencias {$producto->codigo}");
            $this->assertGreaterThanOrEqual(0, $actual, "[{$paso}] I3 existencias negativas {$producto->codigo}");
        }

        $efectivo = $this->efectivoIndependiente();
        $this->assertEqualsWithDelta($efectivo, EfectivoCaja::alCierreDe($this->hoy), 0.001, "[{$paso}] I5 efectivo del sistema");
        // Vale para toda operación que baje el efectivo: salidas nuevas, pero también anular una
        // venta de contado, anular un abono o reactivar un egreso.
        if ($efectivo < $efectivoAntes) {
            $this->assertGreaterThanOrEqual(-0.001, $efectivo, "[{$paso}] I6 la salida dejó la caja en negativo ({$efectivoAntes} → {$efectivo})");
        }
    }
}
