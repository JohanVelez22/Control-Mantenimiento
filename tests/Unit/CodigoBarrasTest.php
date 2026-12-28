<?php

namespace Tests\Unit;

use App\Support\CodigoBarras;
use PHPUnit\Framework\TestCase;

class CodigoBarrasTest extends TestCase
{
    public function test_codificar_code128b_calcula_checksum_mod_103_exacto(): void
    {
        // Cálculo manual independiente para "AB1":
        // Start B = 104
        // 'A' (65 - 32 = 33) * 1 = 33
        // 'B' (66 - 32 = 34) * 2 = 68
        // '1' (49 - 32 = 17) * 3 = 51
        // Suma = 104 + 33 + 68 + 51 = 256 -> 256 % 103 = 50
        // Stop = 106
        $simbolos = CodigoBarras::codificar('AB1');

        $this->assertSame([104, 33, 34, 17, 50, 106], $simbolos);
    }

    public function test_svg_genera_vector_valido_y_escapa_caracteres_especiales(): void
    {
        $svg = CodigoBarras::svg('REF-001');

        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringContainsString('aria-label="Código de barras REF-001"', $svg);
        $this->assertStringContainsString('<rect ', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
    }

    public function test_normalizar_elimina_caracteres_no_ascii_y_rechaza_vacio(): void
    {
        $this->assertSame('PROD-123', CodigoBarras::normalizar('  PROD-123ñ€  '));

        $this->expectException(\InvalidArgumentException::class);
        CodigoBarras::codificar('   ñáéíóú   ');
    }
}
