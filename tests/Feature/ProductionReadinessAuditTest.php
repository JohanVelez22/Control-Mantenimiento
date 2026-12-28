<?php

namespace Tests\Feature;

use App\Models\CategoriaStock;
use App\Models\CierreCaja;
use App\Models\Cliente;
use App\Models\ConceptoCaja;
use App\Models\Cotizacion;
use App\Models\CotizacionItem;
use App\Models\Electronica;
use App\Models\Equipo;
use App\Models\Evento;
use App\Models\Factura;
use App\Models\FacturaItem;
use App\Models\Mantenimiento;
use App\Models\MovimientoCaja;
use App\Models\Proveedor;
use App\Models\Stock;
use App\Models\Tecnico;
use App\Models\User;
use App\Services\EfectivoCaja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductionReadinessAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ConceptoCaja $concepto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin.audit@tecnisystemas.com',
            'role' => 'admin',
            'active' => true,
            'password' => bcrypt('AuditClave#2026'),
        ]);

        $this->concepto = ConceptoCaja::create(['nombre' => 'Servicio Auditoría']);
    }

    public function test_p0_1_proveedor_show_excluye_facturas_anuladas_del_saldo(): void
    {
        $proveedor = Proveedor::create([
            'nombre_razon_social' => 'Proveedor Saldo Test',
            'identificacion' => '900111222',
            'email' => 'prov.saldo@test.com',
            'telefono' => '3001112222',
            'direccion' => 'Calle 1',
            'tipo_entidad' => 'empresa',
            'active' => true,
        ]);

        Factura::create([
            'numero_factura' => 'CMP-AUD-1',
            'tipo_movimiento' => 'compra',
            'facturable_type' => Proveedor::class,
            'facturable_id' => $proveedor->id,
            'fecha' => now()->toDateString(),
            'total_documento' => 500000,
            'total_pagado' => 200000,
            'estado' => 'pendiente_pago',
            'user_id' => $this->admin->id,
        ]);

        Factura::create([
            'numero_factura' => 'CMP-AUD-2',
            'tipo_movimiento' => 'compra',
            'facturable_type' => Proveedor::class,
            'facturable_id' => $proveedor->id,
            'fecha' => now()->toDateString(),
            'total_documento' => 900000,
            'total_pagado' => 0,
            'estado' => 'anulada',
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('proveedores.show', $proveedor));
        $response->assertOk();
        $response->assertViewHas('comprasTotales', fn ($v) => (float) $v === 500000.0);
        $response->assertViewHas('comprasPagadas', fn ($v) => (float) $v === 200000.0);
        $response->assertViewHas('saldoProveedor', fn ($v) => (float) $v === 300000.0);
    }

    public function test_p0_2_anular_movimiento_padre_aborta_si_abono_hijo_esta_en_dia_cerrado(): void
    {
        $fechaPadre = now()->subDays(3)->toDateString();
        $fechaHijoCerrada = now()->subDays(2)->toDateString();

        $padre = MovimientoCaja::create([
            'persona' => 'Cliente Padre',
            'fecha' => $fechaPadre,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'consignacion',
            'monto' => 100000,
            'monto_total' => 300000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);

        $hijo = MovimientoCaja::create([
            'persona' => 'Cliente Padre',
            'fecha' => $fechaHijoCerrada,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'consignacion',
            'monto' => 100000,
            'estado' => 'activo',
            'anulado' => false,
            'parent_id' => $padre->id,
            'user_id' => $this->admin->id,
        ]);

        CierreCaja::create([
            'fecha' => $fechaHijoCerrada,
            'total_ingresos' => 100000,
            'total_egresos' => 0,
            'efectivo' => 0,
            'consignacion' => 100000,
            'saldo_final' => 100000,
            'num_movimientos' => 1,
            'bloqueado' => true,
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('caja.anular', $padre), [
            'motivo' => 'Intento con hijo cerrado',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse((bool) $padre->fresh()->anulado);
        $this->assertFalse((bool) $hijo->fresh()->anulado);
    }

    public function test_p0_2_reactivar_movimiento_padre_no_resucita_hijo_anulado_individualmente(): void
    {
        $hoy = now()->toDateString();

        $padre = MovimientoCaja::create([
            'persona' => 'Cliente Cascada',
            'fecha' => $hoy,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'consignacion',
            'monto' => 100000,
            'monto_total' => 300000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);

        $hijoIndividual = MovimientoCaja::create([
            'persona' => 'Cliente Cascada',
            'fecha' => $hoy,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'consignacion',
            'monto' => 50000,
            'estado' => 'anulado',
            'anulado' => true,
            'anulado_en_cascada' => false,
            'parent_id' => $padre->id,
            'user_id' => $this->admin->id,
        ]);

        $hijoActivo = MovimientoCaja::create([
            'persona' => 'Cliente Cascada',
            'fecha' => $hoy,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'consignacion',
            'monto' => 75000,
            'estado' => 'activo',
            'anulado' => false,
            'parent_id' => $padre->id,
            'user_id' => $this->admin->id,
        ]);

        // Anular padre -> solo marca hijoActivo en cascada
        $this->actingAs($this->admin)->post(route('caja.anular', $padre), [
            'motivo' => 'Anulación temporal',
        ])->assertSessionHas('success');

        $this->assertTrue((bool) $padre->fresh()->anulado);
        $this->assertTrue((bool) $hijoActivo->fresh()->anulado);
        $this->assertTrue((bool) $hijoActivo->fresh()->anulado_en_cascada);
        $this->assertFalse((bool) $hijoIndividual->fresh()->anulado_en_cascada);

        // Reactivar padre -> solo restaura hijoActivo, NO hijoIndividual
        $this->actingAs($this->admin)->post(route('caja.anular', $padre), [
            'accion' => 'reactivar',
        ])->assertSessionHas('success');

        $this->assertFalse((bool) $padre->fresh()->anulado);
        $this->assertFalse((bool) $hijoActivo->fresh()->anulado);
        $this->assertTrue((bool) $hijoIndividual->fresh()->anulado);
    }

    public function test_p0_3_reporte_general_excluye_stock_inactivo_y_filtra_mes_actual(): void
    {
        Stock::create([
            'codigo' => 'STK-ACT',
            'producto' => 'Activo',
            'cantidad' => 10,
            'precio_compra' => 10000,
            'utilidad' => 50,
            'precio_venta' => 15000,
            'active' => true,
            'user_id' => $this->admin->id,
        ]);

        Stock::create([
            'codigo' => 'STK-INA',
            'producto' => 'Inactivo',
            'cantidad' => 100,
            'precio_compra' => 50000,
            'utilidad' => 50,
            'precio_venta' => 75000,
            'active' => false,
            'user_id' => $this->admin->id,
        ]);

        MovimientoCaja::create([
            'persona' => 'Mes Pasado',
            'fecha' => now()->subMonths(2)->toDateString(),
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'efectivo',
            'monto' => 99999,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reportes.index'));
        $response->assertOk();
        $response->assertViewHas('acumulado', fn ($a) => (float) $a['inventario_costo'] === 100000.0 && (float) $a['inventario_utilidad_esperada'] === 50000.0);
        $response->assertViewHas('transacciones', fn ($t) => $t->total() === 0);
    }

    public function test_p1_sec_01_backup_download_y_destroy_bloquean_manifiesto_json(): void
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);
        $manifestPath = $backupDir.DIRECTORY_SEPARATOR.'manifiesto.json';
        $existed = File::exists($manifestPath);
        if (! $existed) {
            File::put($manifestPath, '{}');
        }

        try {
            $this->actingAs($this->admin)
                ->post(route('backups.download', ['filename' => 'manifiesto.json']), [
                    'password' => 'AuditClave#2026',
                ])
                ->assertStatus(400);

            $this->actingAs($this->admin)
                ->deleteJson(route('backups.destroy', ['filename' => 'manifiesto.json']), [
                    'password' => 'AuditClave#2026',
                ])
                ->assertStatus(400);

            $this->assertTrue(File::exists($manifestPath));
        } finally {
            if (! $existed && File::exists($manifestPath)) {
                File::delete($manifestPath);
            }
        }
    }

    public function test_p1_sec_02_invitado_generico_no_enlaza_por_correo_ni_ve_ordenes_anuladas(): void
    {
        $guestGenerico = User::factory()->create([
            'email' => 'invitado@tecnisystemas.com',
            'role' => 'invitado',
            'active' => true,
        ]);

        $clienteConCorreoGenerico = Cliente::create([
            'nombres' => 'Cliente',
            'apellidos' => 'Colision',
            'identificacion' => '555666777',
            'email' => 'invitado@tecnisystemas.com',
            'movil' => '3005556666',
        ]);

        $equipo = Equipo::create([
            'cliente_id' => $clienteConCorreoGenerico->id,
            'nombre' => 'PC',
            'marca' => 'HP',
            'modelo' => 'Pro',
            'serie' => 'SER-SEC-1',
            'user_id' => $this->admin->id,
        ]);

        $tecnico = Tecnico::create([
            'nombre' => 'Tec Sec',
            'identificacion' => 'TEC-SEC-1',
            'especialidad' => 'General',
            'movil' => '3001112233',
            'email' => 'tecsec@test.com',
        ]);

        $ordenActiva = Mantenimiento::create([
            'equipo_id' => $equipo->id,
            'id_orden' => 'ORD-SEC-1',
            'fecha_entrada' => now(),
            'tipo' => 'preventivo',
            'reparacion' => 'software',
            'descripcion' => 'Privada',
            'costo' => 100000,
            'estado' => 'pendiente',
            'tecnico_id' => $tecnico->id,
            'user_id' => $this->admin->id,
            'anulado' => false,
        ]);

        $ordenAnulada = Electronica::create([
            'equipo_id' => $equipo->id,
            'id_orden' => 'ELC-SEC-1',
            'fecha_entrada' => now(),
            'tipo' => 'preventivo',
            'descripcion_problema' => 'Anulada privada',
            'costo' => 100000,
            'estado' => 'pendiente',
            'tecnico_id' => $tecnico->id,
            'user_id' => $this->admin->id,
            'anulado' => true,
        ]);

        // El invitado genérico NO debe enlazar automáticamente al cliente por email
        $this->actingAs($guestGenerico)->get(route('mantenimientos.show', $ordenActiva))->assertForbidden();

        // Incluso con sesión autorizada, una orden anulada NO debe ser visible para invitado
        $this->actingAs($guestGenerico)
            ->withSession(['consultas_autorizadas_elec' => [$ordenAnulada->id]])
            ->get(route('electronicas.show', $ordenAnulada))
            ->assertForbidden();
    }

    public function test_p2_sec_02_user_controller_rechaza_passwords_conocidas(): void
    {
        $response = $this->actingAs($this->admin)->post(route('usuarios.store'), [
            'name' => 'Nuevo Usuario',
            'email' => 'nuevo.conocida@test.com',
            'password' => 'Admin123*',
            'password_confirmation' => 'Admin123*',
            'role' => 'tecnico',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertNull(User::where('email', 'nuevo.conocida@test.com')->first());
    }

    public function test_p2_fin_1_efectivo_caja_verificar_cambio_detecta_negativo_historico(): void
    {
        $dia1 = now()->subDays(2)->toDateString();
        $dia2 = now()->toDateString();

        // Día 1: +100k y -80k (cierre día 1 = +20k)
        $ingresoDia1 = MovimientoCaja::create([
            'persona' => 'Ingreso D1',
            'fecha' => $dia1,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'efectivo',
            'monto' => 100000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);
        MovimientoCaja::create([
            'persona' => 'Egreso D1',
            'fecha' => $dia1,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'egreso',
            'tipo_pago' => 'efectivo',
            'monto' => 80000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);
        // Día 2: +200k (hoy = +220k)
        MovimientoCaja::create([
            'persona' => 'Ingreso D2',
            'fecha' => $dia2,
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'efectivo',
            'monto' => 200000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);

        $antes = EfectivoCaja::actual();
        $ingresoDia1->update(['anulado' => true, 'estado' => 'anulado']);

        // Hoy quedaría +120k, pero Día 1 queda en -80k -> verificarCambio debe bloquearlo
        $error = EfectivoCaja::verificarCambio($antes, 'anular este ingreso', $dia1);
        $this->assertNotNull($error);
    }

    public function test_p1_5_cache_saldos_dashboard_se_invalida_al_crear_movimiento(): void
    {
        $key = 'dashboard_saldos_caja_'.now()->toDateString();
        Cache::put($key, ['stale' => true], 60);
        $this->assertTrue(Cache::has($key));

        MovimientoCaja::create([
            'persona' => 'Cache Test',
            'fecha' => now()->toDateString(),
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'efectivo',
            'monto' => 50000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $this->admin->id,
        ]);

        $this->assertFalse(Cache::has($key));
    }

    public function test_p1_6_categoria_stock_bloquea_cambio_de_tipo_si_hay_productos(): void
    {
        $cat = CategoriaStock::create(['nombre' => 'Pantallas', 'tipo' => 'categoria']);
        Stock::create([
            'codigo' => 'PAN-1',
            'producto' => 'Pantalla LCD',
            'categoria' => 'Pantallas',
            'cantidad' => 2,
            'precio_compra' => 100000,
            'utilidad' => 20,
            'precio_venta' => 120000,
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->put(route('stocks.categorias.update', $cat), [
            'nombre' => 'Pantallas',
            'tipo' => 'subcategoria',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame('categoria', $cat->fresh()->tipo);
    }

    public function test_p2_fin_5_update_factura_rechaza_fecha_futura_y_cero_items(): void
    {
        $cliente = Cliente::create([
            'nombres' => 'Cli',
            'apellidos' => 'Factura',
            'identificacion' => '111222333',
            'movil' => '3001112233',
        ]);

        $factura = Factura::create([
            'numero_factura' => 'VTA-AUD-1',
            'tipo_movimiento' => 'venta',
            'facturable_type' => Cliente::class,
            'facturable_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'total_documento' => 50000,
            'total_pagado' => 0,
            'estado' => 'pendiente_pago',
            'user_id' => $this->admin->id,
        ]);

        FacturaItem::create([
            'factura_id' => $factura->id,
            'descripcion' => 'Servicio',
            'cantidad' => 1,
            'precio_unitario' => 50000,
            'costo_unitario' => 0,
            'subtotal' => 50000,
        ]);

        // Fecha futura rechazada
        $this->actingAs($this->admin)->put(route('inventario.facturas.update', $factura), [
            'fecha' => now()->addDays(2)->toDateString(),
            'total_pagado' => 0,
            'facturable_global' => 'Cliente:'.$cliente->id,
        ])->assertSessionHasErrors(['fecha']);

        // Cero ítems rechazado
        $this->actingAs($this->admin)->put(route('inventario.facturas.update', $factura), [
            'fecha' => now()->toDateString(),
            'total_pagado' => 0,
            'facturable_global' => 'Cliente:'.$cliente->id,
        ])->assertSessionHasErrors(['existing_items']);
    }

    public function test_p3_8_movimiento_caja_store_rechaza_monto_mayor_a_monto_total(): void
    {
        $response = $this->actingAs($this->admin)->post(route('caja.store'), [
            'persona' => 'Cliente Monto',
            'fecha' => now()->toDateString(),
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'efectivo',
            'monto' => 200000,
            'monto_total' => 100000,
        ]);

        $response->assertSessionHasErrors(['monto']);
    }

    public function test_p2_cotizacion_rechazar_bloquea_cotizacion_anulada(): void
    {
        $cliente = Cliente::create([
            'nombres' => 'Cli',
            'apellidos' => 'Cot',
            'identificacion' => '888777666',
            'movil' => '3008887777',
        ]);

        $cot = Cotizacion::create([
            'codigo' => 'COT-AUD-1',
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'validez_dias' => 15,
            'total' => 100000,
            'estado' => 'pendiente',
            'anulado' => true,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('cotizaciones.rechazar', $cot))
            ->assertSessionHas('error');

        $this->assertSame('pendiente', $cot->fresh()->estado);
    }

    public function test_p2_sec_01_tecnico_requiere_password_admin_para_cambiar_precio_de_stock(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico', 'active' => true]);
        $proveedor = Proveedor::create([
            'nombre_razon_social' => 'Proveedor Precio Test',
            'identificacion' => '900888777',
            'email' => 'prov.precio@test.com',
            'telefono' => '3008887777',
            'direccion' => 'Calle 50',
            'tipo_entidad' => 'empresa',
            'active' => true,
        ]);
        $stock = Stock::create([
            'codigo' => 'PRC-1',
            'producto' => 'RAM 16GB',
            'categoria' => 'Memorias',
            'subcategoria' => 'DDR4',
            'cantidad' => 5,
            'proveedor_id' => $proveedor->id,
            'precio_compra' => 100000,
            'utilidad' => 30,
            'precio_venta' => 130000,
            'precio_tecnico' => 120000,
            'active' => true,
            'user_id' => $this->admin->id,
        ]);

        // Sin contraseña de admin, el técnico no puede bajar el precio de venta
        $this->actingAs($tecnico)->put(route('stocks.update', $stock), [
            'codigo' => 'PRC-1',
            'producto' => 'RAM 16GB',
            'categoria' => 'Memorias',
            'subcategoria' => 'DDR4',
            'cantidad' => 5,
            'proveedor_id' => $proveedor->id,
            'precio_compra' => 100000,
            'utilidad' => 10,
            'precio_venta' => 110000,
        ])->assertSessionHasErrors(['admin_password']);

        $this->assertEquals(130000.0, (float) $stock->fresh()->precio_venta);

        // Con contraseña de admin válida, sí se permite
        $this->actingAs($tecnico)->put(route('stocks.update', $stock), [
            'codigo' => 'PRC-1',
            'producto' => 'RAM 16GB',
            'categoria' => 'Memorias',
            'subcategoria' => 'DDR4',
            'cantidad' => 5,
            'proveedor_id' => $proveedor->id,
            'precio_compra' => 100000,
            'utilidad' => 10,
            'precio_venta' => 110000,
            'admin_password' => 'AuditClave#2026',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(110000.0, (float) $stock->fresh()->precio_venta);
    }

    public function test_p2_sec_01_tecnico_requiere_password_admin_para_cambiar_tipo_cliente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico', 'active' => true]);
        $cliente = Cliente::create([
            'nombres' => 'Ana',
            'apellidos' => 'Gómez',
            'tipo_identificacion' => 'cedula_ciudadania',
            'identificacion' => '44556677',
            'genero' => 'femenino',
            'tipo_cliente' => 'cliente',
            'movil' => '3004455667',
        ]);

        $this->actingAs($tecnico)->put(route('clientes.update', $cliente), [
            'nombres' => 'Ana',
            'apellidos' => 'Gómez',
            'tipo_identificacion' => 'cedula_ciudadania',
            'identificacion' => '44556677',
            'genero' => 'femenino',
            'tipo_cliente' => 'tecnico',
            'movil' => '3004455667',
        ])->assertSessionHasErrors(['admin_password']);

        $this->assertSame('cliente', $cliente->fresh()->tipo_cliente);
    }

    public function test_p2_sec_03_anulacion_por_tecnico_registra_admin_autorizador_en_eventos(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico', 'active' => true]);
        $mov = MovimientoCaja::create([
            'persona' => 'Trazabilidad Admin',
            'fecha' => now()->toDateString(),
            'concepto_id' => $this->concepto->id,
            'tipo_movimiento' => 'ingreso',
            'tipo_pago' => 'consignacion',
            'monto' => 50000,
            'estado' => 'activo',
            'anulado' => false,
            'user_id' => $tecnico->id,
        ]);

        $this->actingAs($tecnico)->post(route('caja.anular', $mov), [
            'admin_password' => 'AuditClave#2026',
            'motivo' => 'Error de digitación en monto',
        ])->assertSessionHas('success');

        $evento = Evento::where('accion', 'motivo_anulacion')
            ->where('modelo_id', $mov->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($evento);
        $this->assertStringContainsString($this->admin->name, (string) $evento->descripcion);
    }

    public function test_p2_cotizacion_item_recalcula_subtotal_al_actualizar(): void
    {
        $cliente = Cliente::create([
            'nombres' => 'Cli',
            'apellidos' => 'Item',
            'identificacion' => '10101010',
            'movil' => '3001010101',
        ]);
        $cot = Cotizacion::create([
            'codigo' => 'COT-ITEM-1',
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'validez_dias' => 15,
            'total' => 20000,
            'estado' => 'pendiente',
            'user_id' => $this->admin->id,
        ]);
        $item = CotizacionItem::create([
            'cotizacion_id' => $cot->id,
            'tipo' => 'libre',
            'descripcion' => 'Mantenimiento',
            'cantidad' => 2,
            'precio_unitario' => 10000,
            'subtotal' => 20000,
        ]);

        $item->update(['cantidad' => 3, 'precio_unitario' => 15000]);
        $this->assertEquals(45000.0, (float) $item->fresh()->subtotal);
    }

    public function test_wcag_encabezados_h1_aria_labels_y_formularios_asociados(): void
    {
        foreach ([
            route('dashboard'),
            route('caja.index'),
            route('mantenimientos.index'),
            route('electronicas.index'),
            route('stocks.index'),
            route('clientes.index'),
            route('cotizaciones.index'),
            route('inventario.venta.create'),
            route('inventario.compra.create'),
        ] as $url) {
            $resp = $this->actingAs($this->admin)->get($url);
            $resp->assertOk();
            $resp->assertSee('<h1', false);
        }

        $this->actingAs($this->admin)->get(route('mantenimientos.create'))
            ->assertOk()
            ->assertSee('for="mant_equipo_id"', false)
            ->assertSee('for="mant_fecha_entrada"', false)
            ->assertSee('for="costo_visual"', false);

        $this->actingAs($this->admin)->get(route('clientes.create'))
            ->assertOk()
            ->assertSee('for="cli_nombres"', false)
            ->assertSee('for="cli_identificacion"', false);
    }
}
