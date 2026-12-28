<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Livewire\HistorialMovimientos;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HistorialMovimientosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function deposito(): User
    {
        return User::where('email', 'deposito@displaysur.com.ar')->firstOrFail();
    }

    public function test_la_pantalla_muestra_el_historial_de_movimientos_con_producto_usuario_y_cambios(): void
    {
        $this->actingAs($this->deposito())
            ->get(route('movimientos.index'))
            ->assertOk()
            ->assertSee('Movimientos')
            ->assertSee('Historial de cambios de stock')
            ->assertSee('Ir a Productos')
            ->assertSee('SOP-PISO')
            ->assertSee('Soporte de piso para pantalla')
            ->assertSee('Stock inicial')
            ->assertSee('Alta');

        Livewire::test(HistorialMovimientos::class)
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === Movimiento::count())
            ->assertViewHas('totalMovimientos', Movimiento::count());

        Livewire::test(HistorialMovimientos::class)
            ->set('busqueda', 'TV-55-4K')
            ->assertSee('TV-55-4K')
            ->assertSee('TV LED 55')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);
    }

    public function test_filtra_por_tipo_de_movimiento(): void
    {
        $deposito = $this->deposito();
        $producto = Producto::where('codigo', 'TV-55-4K')->firstOrFail();

        $producto->movimientos()->create([
            'user_id' => $deposito->id,
            'tipo' => TipoMovimiento::Ajuste,
            'motivo' => 'Recuento físico de prueba',
            'stock_total_anterior' => 12,
            'stock_total_nuevo' => 13,
            'en_reparacion_anterior' => 1,
            'en_reparacion_nuevo' => 1,
            'fuera_servicio_anterior' => 0,
            'fuera_servicio_nuevo' => 0,
        ]);

        $this->actingAs($deposito);

        Livewire::test(HistorialMovimientos::class)
            ->set('filtroTipo', TipoMovimiento::Ajuste->value)
            ->assertSee('Recuento físico de prueba')
            ->assertDontSee('Stock inicial de carga demo')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);

        Livewire::test(HistorialMovimientos::class)
            ->set('filtroTipo', TipoMovimiento::Alta->value)
            ->assertSee('Stock inicial de carga demo')
            ->assertDontSee('Recuento físico de prueba')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 14);
    }

    public function test_filtra_por_busqueda_de_producto_codigo_motivo_y_usuario(): void
    {
        $deposito = $this->deposito();
        $producto = Producto::where('codigo', 'CAB-HDMI10')->firstOrFail();

        $producto->movimientos()->create([
            'user_id' => $deposito->id,
            'tipo' => TipoMovimiento::Ajuste,
            'motivo' => 'Cambio por cable dañado',
            'stock_total_anterior' => 40,
            'stock_total_nuevo' => 39,
            'en_reparacion_anterior' => 2,
            'en_reparacion_nuevo' => 2,
            'fuera_servicio_anterior' => 3,
            'fuera_servicio_nuevo' => 4,
        ]);

        $this->actingAs($deposito);

        Livewire::test(HistorialMovimientos::class)
            ->set('busqueda', 'TV-55-4K')
            ->assertSee('TV-55-4K')
            ->assertDontSee('CAB-HDMI10')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);

        Livewire::test(HistorialMovimientos::class)
            ->set('busqueda', 'cable dañado')
            ->assertSee('Cambio por cable dañado')
            ->assertSee('CAB-HDMI10')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);

        Livewire::test(HistorialMovimientos::class)
            ->set('busqueda', 'Martín')
            ->assertSee('Cambio por cable dañado')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);
    }

    public function test_filtra_por_rango_de_fechas_y_permite_limpiar(): void
    {
        $deposito = $this->deposito();
        $producto = Producto::where('codigo', 'TV-55-4K')->firstOrFail();

        $antiguo = $producto->movimientos()->create([
            'user_id' => $deposito->id,
            'tipo' => TipoMovimiento::Ajuste,
            'motivo' => 'Movimiento antiguo',
            'stock_total_anterior' => 12,
            'stock_total_nuevo' => 11,
            'en_reparacion_anterior' => 1,
            'en_reparacion_nuevo' => 1,
            'fuera_servicio_anterior' => 0,
            'fuera_servicio_nuevo' => 0,
        ]);
        $antiguo->forceFill(['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)])->save();

        $reciente = $producto->movimientos()->create([
            'user_id' => $deposito->id,
            'tipo' => TipoMovimiento::Ajuste,
            'motivo' => 'Movimiento reciente',
            'stock_total_anterior' => 11,
            'stock_total_nuevo' => 12,
            'en_reparacion_anterior' => 1,
            'en_reparacion_nuevo' => 1,
            'fuera_servicio_anterior' => 0,
            'fuera_servicio_nuevo' => 0,
        ]);
        $reciente->forceFill(['created_at' => now()->subDay(), 'updated_at' => now()->subDay()])->save();

        $this->actingAs($deposito);

        Livewire::test(HistorialMovimientos::class)
            ->set('busqueda', 'Movimiento ')
            ->set('desde', now()->subDays(2)->format('Y-m-d'))
            ->set('hasta', now()->format('Y-m-d'))
            ->assertSee('Movimiento reciente')
            ->assertDontSee('Movimiento antiguo')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);

        Livewire::test(HistorialMovimientos::class)
            ->set('desde', now()->subDays(2)->format('Y-m-d'))
            ->set('hasta', now()->format('Y-m-d'))
            ->call('limpiarFiltros')
            ->assertSet('desde', '')
            ->assertSet('hasta', '')
            ->assertSet('busqueda', '')
            ->assertSet('filtroTipo', '')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === Movimiento::count());
    }

    public function test_muestra_los_cambios_de_stock_del_movimiento(): void
    {
        $deposito = $this->deposito();
        $producto = Producto::where('codigo', 'TV-55-4K')->firstOrFail();

        $producto->movimientos()->create([
            'user_id' => $deposito->id,
            'tipo' => TipoMovimiento::Ajuste,
            'motivo' => 'Ajuste con múltiples cambios',
            'stock_total_anterior' => 12,
            'stock_total_nuevo' => 15,
            'en_reparacion_anterior' => 1,
            'en_reparacion_nuevo' => 2,
            'fuera_servicio_anterior' => 0,
            'fuera_servicio_nuevo' => 1,
        ]);

        $this->actingAs($deposito);

        Livewire::test(HistorialMovimientos::class)
            ->set('busqueda', 'múltiples cambios')
            ->assertSee('Ajuste con múltiples cambios')
            ->assertSee('Total')
            ->assertSee('12 → 15')
            ->assertSee('En reparación')
            ->assertSee('1 → 2')
            ->assertSee('Fuera de servicio')
            ->assertSee('0 → 1');
    }

    public function test_muestra_y_filtra_los_movimientos_de_incidencia_y_resolucion(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(HistorialMovimientos::class)
            ->assertSee('Cada alta, ajuste, incidencia o resolución guarda la fecha')
            ->set('filtroTipo', TipoMovimiento::Incidencia->value)
            ->assertSee('Devolución de PED-'.now()->year.'-0004: 1 dañada (a reparación)')
            ->assertSee('Devolución de PED-'.now()->year.'-0004: 1 faltante (descontada del stock)')
            ->assertDontSee('Stock inicial de carga demo')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 2);

        Livewire::test(HistorialMovimientos::class)
            ->set('filtroTipo', TipoMovimiento::Resolucion->value)
            ->assertSee('Resolución')
            ->assertSee('faltante · 1 u.')
            ->assertSee('reingreso a stock')
            ->assertDontSee('Stock inicial de carga demo')
            ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1);
    }
}
