<?php

namespace App\Models;

use App\Services\OrdenService;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Factura extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'numero_factura',
        'tipo_movimiento',
        'estado',
        'facturable_id',
        'facturable_type',
        'total_documento',
        'total_pagado',
        'observaciones',
        'fecha',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'total_documento' => 'decimal:2',
            'total_pagado' => 'decimal:2',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────

    /** Cliente O Proveedor asociado (polimórfico) */
    public function facturable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Ítems de la factura */
    public function items(): HasMany
    {
        return $this->hasMany(FacturaItem::class);
    }

    /** Usuario que registró */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Cotización de origen si fue convertida */
    public function cotizacion()
    {
        return $this->hasOne(Cotizacion::class, 'factura_id');
    }

    public function getCotizacionOrigenAttribute(): ?Cotizacion
    {
        if ($this->relationLoaded('cotizacion')) {
            if ($this->cotizacion) {
                return $this->cotizacion;
            }
        } else {
            $cot = $this->cotizacion()->first();
            if ($cot) {
                return $cot;
            }
        }
        if (! empty($this->observaciones) && preg_match('/Cotización #([A-Za-z0-9-]+)/', $this->observaciones, $m)) {
            return Cotizacion::where('codigo', $m[1])->first();
        }

        return null;
    }

    /** Saldo pendiente (lo que aún se debe). Columna generada en BD con fallback en memoria */
    public function getSaldoPendienteAttribute(): float
    {
        if (isset($this->attributes['saldo_pendiente'])) {
            return max(0, (float) $this->attributes['saldo_pendiente']);
        }

        return max(0, (float) ($this->total_documento ?? 0) - (float) ($this->total_pagado ?? 0));
    }

    /** Saldo a favor (lo que se pagó de más). Columna generada en BD con fallback en memoria */
    public function getSaldoAFavorAttribute(): float
    {
        if (isset($this->attributes['saldo_a_favor'])) {
            return max(0, (float) $this->attributes['saldo_a_favor']);
        }

        return max(0, (float) ($this->total_pagado ?? 0) - (float) ($this->total_documento ?? 0));
    }

    public function getEstaAnuladaAttribute(): bool
    {
        return $this->estado === 'anulada';
    }

    public function getTieneSaldoAttribute(): bool
    {
        return $this->saldo_pendiente > 0;
    }

    /** Costo total de adquisición de los productos en la factura */
    public function getCostoTotalAttribute(): float
    {
        // Con el costo guardado en cada ítem al venderlo (M-11): si se usa el costo vigente
        // del producto, la utilidad de una venta pasada cambia con cada compra nueva.
        return (float) $this->items->sum(function ($item) {
            $costo = $item->costo_unitario ?? $item->stock?->precio_compra ?? 0;

            return (float) $item->cantidad * (float) $costo;
        });
    }

    /** Utilidad o pérdida de la factura (aplica para ventas) */
    public function getUtilidadAttribute(): float
    {
        if ($this->tipo_movimiento !== 'venta') {
            return 0;
        }

        return (float) $this->total_documento - $this->costo_total;
    }

    /**
     * Sincroniza y recalcula el total pagado a partir de los movimientos de caja activos
     * asociados a la factura, actualizando automáticamente el estado y los saldos.
     */
    public const float EPSILON = 0.01;

    /**
     * M-19: ¿$monto supera a $tope? Se compara en centavos enteros. EPSILON sirve para
     * comparar valores leídos de la base, nunca como margen permitido: con
     * "monto > tope + EPSILON" se aceptaba un pago de un centavo de más, que quedaba oculto.
     */
    public static function superaMonto(float|int|string|null $monto, float|int|string|null $tope): bool
    {
        return (int) round((float) $monto * 100) > (int) round((float) $tope * 100);
    }

    public function movimientosCaja(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class, 'factura_id');
    }

    /**
     * Recalcula el total pagado sumando los movimientos de caja asociados.
     * Actualiza el estado según el saldo pendiente.
     */
    public function recalcularPagos(): void
    {
        if (DB::transactionLevel() > 0 && $this->exists) {
            static::where('id', $this->id)->lockForUpdate()->first();
        }

        $expectedTipo = $this->tipo_movimiento === 'venta' ? 'ingreso' : 'egreso';

        $directMovIds = MovimientoCaja::where('estado', 'activo')
            ->where('anulado', false)
            ->where('tipo_movimiento', $expectedTipo)
            ->where('factura_id', $this->id)
            ->pluck('id');

        $pagosCaja = MovimientoCaja::where('estado', 'activo')
            ->where('anulado', false)
            ->where('tipo_movimiento', $expectedTipo)
            ->where(function ($q) use ($directMovIds) {
                if ($directMovIds->isNotEmpty()) {
                    $q->whereIn('id', $directMovIds)
                        ->orWhereIn('parent_id', $directMovIds);
                }
                $q->orWhere('factura_id', $this->id);
            })
            ->sum('monto');

        $this->total_pagado = $this->estado === 'anulada' ? 0.0 : (float) $pagosCaja;

        if ($this->estado !== 'anulada') {
            $saldo = max(0, (float) $this->total_documento - $pagosCaja);
            $this->estado = $saldo > self::EPSILON ? 'pendiente_pago' : 'emitida';

            // Limpiar etiqueta "⚠️ SALDO PENDIENTE" antigua y duplicados repetitivos de anulación/reactivación
            $lineas = array_filter(explode("\n", $this->observaciones ?? ''), fn ($l) => ! str_contains($l, 'SALDO PENDIENTE:'));
            $tagLines = [];
            $contentLines = [];
            foreach ($lineas as $l) {
                $trimmed = trim($l);
                if (preg_match('/^\[(ANULADA|REACTIVADA) el .* por .*\]$/u', $trimmed)) {
                    $tagLines[] = $trimmed;
                } else {
                    $contentLines[] = $l;
                }
            }
            if (! empty($tagLines)) {
                $contentLines[] = end($tagLines);
            }
            $obsLimpia = trim(implode("\n", $contentLines));

            if ($saldo > self::EPSILON) {
                $obsLimpia .= ($obsLimpia ? "\n" : '').'⚠️ SALDO PENDIENTE: $'.number_format($saldo, 0, ',', '.');
            }
            $this->observaciones = $obsLimpia ?: null;
        }

        $this->save();
    }

    // ─── Helpers estáticos ────────────────────────────────────────

    /** Genera el siguiente número de factura correlativo (atómico con lockForUpdate) */
    public static function siguienteNumero(string $prefijo = 'F'): string
    {
        return app(OrdenService::class)
            ->siguiente($prefijo, static::class, 'numero_factura');
    }
}
