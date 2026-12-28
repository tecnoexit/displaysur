<?php

namespace Tests\Unit;

use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use Tests\TestCase;

class MovimientoTest extends TestCase
{
    public function test_el_enum_de_tipos_tiene_etiquetas_en_espanol(): void
    {
        $this->assertSame('alta', TipoMovimiento::Alta->value);
        $this->assertSame('Alta', TipoMovimiento::Alta->etiqueta());
        $this->assertSame('ajuste', TipoMovimiento::Ajuste->value);
        $this->assertSame('Ajuste', TipoMovimiento::Ajuste->etiqueta());
    }

    public function test_cambios_devuelve_solo_los_campos_modificados(): void
    {
        $movimiento = new Movimiento([
            'tipo' => TipoMovimiento::Ajuste,
            'stock_total_anterior' => 10,
            'stock_total_nuevo' => 8,
            'en_reparacion_anterior' => 0,
            'en_reparacion_nuevo' => 2,
            'fuera_servicio_anterior' => 1,
            'fuera_servicio_nuevo' => 1,
        ]);

        $this->assertSame([
            ['campo' => 'Total', 'anterior' => 10, 'nuevo' => 8, 'delta' => -2],
            ['campo' => 'En reparación', 'anterior' => 0, 'nuevo' => 2, 'delta' => 2],
        ], $movimiento->cambios());
    }
}
