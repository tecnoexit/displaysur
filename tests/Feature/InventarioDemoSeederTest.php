<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Producto;
use Database\Seeders\InventarioDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarioDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seedero_carga_un_catalogo_coherente_con_sus_altas(): void
    {
        // Solo el seeder de inventario: las etapas siguientes agregan movimientos de incidencia y resolución.
        $this->seed(InventarioDemoSeeder::class);

        $this->assertGreaterThan(0, Categoria::count());
        $this->assertSame(Producto::count(), Movimiento::count());

        foreach (Producto::with('movimientos')->get() as $producto) {
            $this->assertGreaterThanOrEqual(
                $producto->en_reparacion + $producto->fuera_servicio,
                $producto->stock_total,
                "Stock inconsistente en {$producto->codigo}",
            );

            $this->assertCount(1, $producto->movimientos, "Debe haber un alta para {$producto->codigo}");
            $alta = $producto->movimientos->first();
            $this->assertSame(TipoMovimiento::Alta, $alta->tipo);
            $this->assertSame(0, $alta->stock_total_anterior);
            $this->assertSame($producto->stock_total, $alta->stock_total_nuevo);
            $this->assertSame($producto->en_reparacion, $alta->en_reparacion_nuevo);
            $this->assertSame($producto->fuera_servicio, $alta->fuera_servicio_nuevo);
        }
    }

    public function test_el_seedero_es_idempotente(): void
    {
        $this->seed();

        $categorias = Categoria::count();
        $productos = Producto::count();
        $movimientos = Movimiento::count();

        $this->seed();

        $this->assertSame($categorias, Categoria::count());
        $this->assertSame($productos, Producto::count());
        $this->assertSame($movimientos, Movimiento::count());
    }
}
