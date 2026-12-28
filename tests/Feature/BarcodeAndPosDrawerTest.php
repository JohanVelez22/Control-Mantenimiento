<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeAndPosDrawerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $tecnico;

    private User $invitado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $this->tecnico = User::factory()->create(['role' => 'tecnico', 'active' => true]);
        $this->invitado = User::factory()->create(['role' => 'invitado', 'active' => true]);
    }

    public function test_buscar_por_codigo_retorna_producto_activo_e_insensible_a_mayusculas(): void
    {
        $stock = Stock::create([
            'codigo' => 'EAN-770123456',
            'producto' => 'SSD NVMe 512GB',
            'categoria' => 'Discos',
            'subcategoria' => 'SSD',
            'cantidad' => 8,
            'precio_compra' => 120000,
            'utilidad' => 25,
            'precio_venta' => 150000,
            'precio_tecnico' => 135000,
            'active' => true,
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->tecnico)
            ->getJson(route('api.stocks.por-codigo', ['codigo' => 'ean-770123456']));

        $response->assertOk()
            ->assertJson([
                'found' => true,
                'stock' => [
                    'id' => $stock->id,
                    'codigo' => 'EAN-770123456',
                    'producto' => 'SSD NVMe 512GB',
                    'cantidad' => 8,
                    'precio_venta' => 150000,
                    'precio_tecnico' => 135000,
                ],
            ]);
    }

    public function test_buscar_por_codigo_ignora_productos_inactivos_y_devuelve_404(): void
    {
        Stock::create([
            'codigo' => 'INACT-999',
            'producto' => 'Producto Anulado',
            'cantidad' => 5,
            'precio_compra' => 10000,
            'utilidad' => 20,
            'precio_venta' => 12000,
            'active' => false,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('api.stocks.por-codigo', ['codigo' => 'INACT-999']))
            ->assertNotFound()
            ->assertJson(['found' => false]);
    }

    public function test_buscar_por_codigo_rechaza_vacio_y_bloquea_invitado(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('api.stocks.por-codigo', ['codigo' => '   ']))
            ->assertStatus(422)
            ->assertJson(['found' => false]);

        $this->actingAs($this->invitado)
            ->get(route('api.stocks.por-codigo', ['codigo' => 'ABC-1']))
            ->assertRedirect(route('dashboard'));
    }

    public function test_etiqueta_codigo_de_barras_renderiza_svg_pos_y_a4_con_copias_acotadas(): void
    {
        $stock = Stock::create([
            'codigo' => 'LBL-2026',
            'producto' => 'Teclado Mecánico RGB',
            'cantidad' => 4,
            'precio_compra' => 80000,
            'utilidad' => 25,
            'precio_venta' => 100000,
            'active' => true,
            'user_id' => $this->admin->id,
        ]);

        // Formato POS con 3 copias
        $respPos = $this->actingAs($this->tecnico)
            ->get(route('stocks.etiqueta', ['stock' => $stock->id, 'formato' => 'pos', 'copias' => 3]));
        $respPos->assertOk();
        $respPos->assertSee('sheet-pos');
        $respPos->assertSee('LBL-2026');
        $respPos->assertSee('<svg xmlns="http://www.w3.org/2000/svg"', false);
        $this->assertSame(3, substr_count($respPos->getContent(), 'class="label-card"'));

        // Formato A4 con límite máximo 40 (si piden 999 se acota a 40)
        $respA4 = $this->actingAs($this->admin)
            ->get(route('stocks.etiqueta', ['stock' => $stock->id, 'formato' => 'a4', 'copias' => 999]));
        $respA4->assertOk();
        $respA4->assertSee('sheet-a4');
        $this->assertSame(40, substr_count($respA4->getContent(), 'class="label-card"'));
    }

    public function test_abrir_cajon_pos_registra_auditoria_y_devuelve_ticket_url(): void
    {
        $response = $this->actingAs($this->tecnico)
            ->postJson(route('caja.abrir-cajon'), [
                'motivo' => 'Dar cambio a cliente en mostrador',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure(['success', 'message', 'ticket_url']);

        $evento = Evento::where('accion', 'apertura_cajon')->latest('id')->first();
        $this->assertNotNull($evento);
        $this->assertSame($this->tecnico->id, $evento->user_id);
        $this->assertStringContainsString('Dar cambio a cliente en mostrador', (string) $evento->descripcion);
    }

    public function test_abrir_cajon_pos_exige_motivo_y_bloquea_invitado(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('caja.abrir-cajon'), ['motivo' => 'ab'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo']);

        $this->actingAs($this->invitado)
            ->post(route('caja.abrir-cajon'), ['motivo' => 'Intento no autorizado'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_ticket_cajon_pos_renderiza_comprobante_80mm(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('caja.abrir-cajon.ticket', ['motivo' => 'Arqueo parcial']));

        $response->assertOk();
        $response->assertSee('APERTURA MANUAL DE CAJÓN POS');
        $response->assertSee('Arqueo parcial');
        $response->assertSee('window.print()', false);
    }

    public function test_vistas_venta_compra_stock_y_caja_exponen_controles_pos(): void
    {
        $stock = Stock::create([
            'codigo' => 'UI-POS-1',
            'producto' => 'Cable HDMI 2m',
            'cantidad' => 10,
            'precio_compra' => 10000,
            'utilidad' => 50,
            'precio_venta' => 15000,
            'active' => true,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('inventario.venta.create'))
            ->assertOk()
            ->assertSee('barcode-scan-venta')
            ->assertSee('data-barcode-camera', false);

        $this->actingAs($this->admin)->get(route('inventario.compra.create'))
            ->assertOk()
            ->assertSee('barcode-scan-compra')
            ->assertSee('data-barcode-camera', false);

        $this->actingAs($this->admin)->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertSee(route('stocks.etiqueta', $stock->id), false);

        $this->actingAs($this->admin)->get(route('caja.index'))
            ->assertOk()
            ->assertSee('openCajonModal()', false);
    }
}
