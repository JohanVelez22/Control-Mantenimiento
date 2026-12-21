<?php

namespace App\Services;

use App\Models\CierreCaja;
use App\Models\Factura;
use App\Models\MovimientoCaja;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Efectivo físico que hay en la caja según el sistema.
 *
 * Una salida en efectivo no puede ser mayor que el efectivo registrado: antes se aceptaba
 * un egreso de $99.999.999 con la caja casi vacía y el efectivo quedaba en negativo, lo que
 * dañaba el arqueo de ese día y de los siguientes. Si el dinero salió de una plata que no
 * estaba registrada, lo correcto es registrar primero ese ingreso (por ejemplo, «Apertura
 * de caja») o usar Consignación.
 */
class EfectivoCaja
{
    /** Efectivo al final del día $fecha (último conteo real + movimientos posteriores). */
    public static function alCierreDe(string $fecha): float
    {
        $siguiente = Carbon::parse($fecha)->addDay()->toDateString();

        return CierreCaja::saldoInicialEfectivo($siguiente);
    }

    /**
     * Mensaje de error si una salida en efectivo de $monto con fecha $fecha deja la caja en
     * negativo; null si alcanza. Se revisa el día del movimiento y también hoy: un egreso con
     * fecha pasada no puede gastar dinero que ya salió después.
     *
     * $devuelto es lo que el propio movimiento ya restaba (al editarlo), para no contarlo dos veces.
     */
    public static function verificarSalida(string $fecha, float $monto, float $devuelto = 0.0): ?string
    {
        $fecha = Carbon::parse($fecha)->toDateString();
        $hoy = now()->toDateString();

        $disponible = self::alCierreDe($fecha);
        if ($fecha < $hoy) {
            $disponible = min($disponible, self::alCierreDe($hoy));
        }
        $disponible += $devuelto;

        if (! Factura::superaMonto($monto, $disponible)) {
            return null;
        }

        $fmt = fn (float $v) => '$ '.number_format($v, 0, ',', '.');

        if ($disponible < 0) {
            return 'No hay suficiente efectivo en caja para esta salida de '.$fmt($monto)
                .'. El efectivo registrado ya está en negativo ('.$fmt($disponible).'): revise y corrija'
                .' en Caja los movimientos en efectivo anteriores antes de registrar más salidas.';
        }

        return 'No hay suficiente efectivo en caja para esta salida de '.$fmt($monto)
            .'. Efectivo registrado: '.$fmt($disponible)
            .'. Si el dinero salió de una plata que no estaba registrada, registre primero ese ingreso'
            .' (por ejemplo, «Apertura de caja») o elija Consignación como medio de pago.';
    }

    /** Efectivo registrado hoy (incluye los cambios aún no confirmados de la transacción en curso). */
    public static function actual(): float
    {
        return self::alCierreDe(now()->toDateString());
    }

    /**
     * Mensaje de error si un cambio YA aplicado dentro de la transacción (anular una venta pagada
     * en efectivo, anular un abono, reactivar un egreso, pasar un ingreso a consignación…) bajó el
     * efectivo y lo dejó en negativo; null si no. $antes es EfectivoCaja::actual() antes del cambio.
     * Quien llama debe deshacer la transacción si recibe un mensaje.
     *
     * Antes solo se revisaban las salidas nuevas: anular una venta de contado cuyo dinero ya se
     * había gastado dejaba la caja en negativo sin aviso.
     */
    public static function verificarCambio(float $antes, string $accion, ?string $fecha = null): ?string
    {
        $hoy = now()->toDateString();
        $despuesHoy = self::actual();
        // Si el cambio no redujo el efectivo (ej. consignación o anulación de egreso que lo mejora), nunca bloquear.
        if ($despuesHoy >= $antes - Factura::EPSILON / 2) {
            return null;
        }

        $despues = $despuesHoy;
        if ($fecha !== null) {
            $fechaNorm = Carbon::parse($fecha)->toDateString();
            if ($fechaNorm < $hoy) {
                $despues = min($despues, self::alCierreDe($fechaNorm));
            }
        }
        if ($despues >= -Factura::EPSILON / 2) {
            return null;
        }

        return 'No se puede '.$accion.': el efectivo registrado en caja quedaría en $ '.number_format($despues, 0, ',', '.')
            .'. Ese dinero ya salió de la caja. Si de verdad se devuelve, registre primero el ingreso de donde sale'
            .' (por ejemplo, «Apertura de caja») o anule antes la salida en efectivo que lo usó.';
    }

    /**
     * Serializa operaciones que reducen efectivo físico en MySQL mediante GET_LOCK
     * para cerrar ventanas TOCTOU bajo REPEATABLE READ entre cajeros concurrentes.
     * En SQLite (testing) ejecuta el callback directamente.
     */
    public static function serializar(\Closure $callback): mixed
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return $callback();
        }

        $lockName = 'wolfcore_caja_efectivo_'.DB::connection()->getDatabaseName();
        $adquirido = DB::selectOne('SELECT GET_LOCK(?, 5) AS adquirido', [$lockName]);
        if ((int) ($adquirido->adquirido ?? 0) !== 1) {
            throw new \RuntimeException('La caja está procesando otra operación en efectivo. Intente nuevamente en un segundo.');
        }

        try {
            return $callback();
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    /** Lo que un movimiento existente resta hoy del efectivo (0 si no es una salida en efectivo activa). */
    public static function salidaActual(MovimientoCaja $movimiento): float
    {
        if ($movimiento->anulado || $movimiento->estado !== 'activo'
            || $movimiento->tipo_movimiento !== 'egreso' || $movimiento->tipo_pago !== 'efectivo') {
            return 0.0;
        }

        return (float) $movimiento->monto;
    }
}
