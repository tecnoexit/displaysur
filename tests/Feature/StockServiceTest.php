<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resumen_calcula_el_disponible_fisico_y_cumple_la_invariante(): void
    {
        $producto = Producto::factory()->create([
            'stock_total' => 10,
            'en_reparacion' => 2,
            'fuera_servicio' => 1,
        ]);

        $resumen = app(StockService::class)->resumen($producto);

        $this->assertSame([
            'total' => 10,
            'en_reparacion' => 2,
            'fuera_servicio' => 1,
            'disponible_fisico' => 7,
            'apartado' => 0,
            'reservado' => 0,
            'disponible' => 7,
        ], $resumen);

        $this->assertSame(
            $resumen['total'],
            $resumen['en_reparacion']
                + $resumen['fuera_servicio']
                + $resumen['apartado']
                + $resumen['reservado']
                + $resumen['disponible'],
        );
    }

    public function test_resumen_no_devuelve_valores_negativos_con_datos_inconsistentes(): void
    {
        $producto = new Producto([
            'stock_total' => 2,
            'en_reparacion' => 3,
            'fuera_servicio' => 1,
        ]);

        $resumen = app(StockService::class)->resumen($producto);

        $this->assertSame(0, $resumen['disponible_fisico']);
        $this->assertSame(0, $resumen['apartado']);
        $this->assertSame(0, $resumen['reservado']);
        $this->assertSame(0, $resumen['disponible']);
    }

    public function test_resumen_de_un_producto_todo_no_disponible_da_cero(): void
    {
        $producto = Producto::factory()->todoNoDisponible()->create();

        $resumen = app(StockService::class)->resumen($producto);

        $this->assertSame(4, $producto->stock_total);
        $this->assertSame(2, $resumen['en_reparacion']);
        $this->assertSame(2, $resumen['fuera_servicio']);
        $this->assertSame(0, $resumen['disponible_fisico']);
        $this->assertSame(0, $resumen['disponible']);
    }

    public function test_registrar_alta_crea_el_movimiento_con_los_valores_iniciales(): void
    {
        $usuario = User::factory()->create();
        $producto = Producto::factory()->create([
            'stock_total' => 8,
            'en_reparacion' => 1,
            'fuera_servicio' => 2,
        ]);

        $movimiento = app(StockService::class)->registrarAlta($producto, $usuario, 'Compra inicial');

        $this->assertInstanceOf(Movimiento::class, $movimiento);
        $this->assertSame(TipoMovimiento::Alta, $movimiento->tipo);
        $this->assertSame('Compra inicial', $movimiento->motivo);
        $this->assertSame($usuario->id, $movimiento->user_id);
        $this->assertSame(0, $movimiento->stock_total_anterior);
        $this->assertSame(8, $movimiento->stock_total_nuevo);
        $this->assertSame(0, $movimiento->en_reparacion_anterior);
        $this->assertSame(1, $movimiento->en_reparacion_nuevo);
        $this->assertSame(0, $movimiento->fuera_servicio_anterior);
        $this->assertSame(2, $movimiento->fuera_servicio_nuevo);
    }

    public function test_registrar_alta_no_crea_movimiento_cuando_el_stock_es_cero(): void
    {
        $producto = Producto::factory()->sinStock()->create();

        $this->assertNull(app(StockService::class)->registrarAlta($producto));
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_ajustar_actualiza_el_producto_y_registra_el_movimiento(): void
    {
        $usuario = User::factory()->create();
        $producto = Producto::factory()->create([
            'stock_total' => 10,
            'en_reparacion' => 1,
            'fuera_servicio' => 0,
        ]);

        $movimiento = app(StockService::class)->ajustar($producto, 12, 2, 1, 'Recuento físico', $usuario);

        $this->assertSame(12, $producto->stock_total);
        $this->assertSame(2, $producto->en_reparacion);
        $this->assertSame(1, $producto->fuera_servicio);
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'stock_total' => 12,
            'en_reparacion' => 2,
            'fuera_servicio' => 1,
        ]);

        $this->assertSame(TipoMovimiento::Ajuste, $movimiento->tipo);
        $this->assertSame('Recuento físico', $movimiento->motivo);
        $this->assertSame($usuario->id, $movimiento->user_id);
        $this->assertSame(10, $movimiento->stock_total_anterior);
        $this->assertSame(12, $movimiento->stock_total_nuevo);
        $this->assertSame(1, $movimiento->en_reparacion_anterior);
        $this->assertSame(2, $movimiento->en_reparacion_nuevo);
        $this->assertSame(0, $movimiento->fuera_servicio_anterior);
        $this->assertSame(1, $movimiento->fuera_servicio_nuevo);
        $this->assertSame(1, $producto->movimientos()->count());
    }

    public function test_ajustar_bloquea_la_fila_del_producto_para_evitar_condiciones_de_carrera(): void
    {
        $producto = Producto::factory()->create(['stock_total' => 10]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(StockService::class)->ajustar($producto, 11, 0, 0, 'Compra de una unidad');

        $consultas = collect(DB::getQueryLog())->pluck('query')->all();
        DB::disableQueryLog();

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => str_contains(strtolower($sql), 'productos')
                    && str_contains(strtolower($sql), 'for update'),
            ),
            'El ajuste debe bloquear la fila del producto con lockForUpdate.',
        );
    }

    public function test_ajustar_rechaza_valores_negativos(): void
    {
        $producto = Producto::factory()->create(['stock_total' => 10]);

        foreach ([
            ['total' => -1, 'en_reparacion' => 0, 'fuera_servicio' => 0, 'campo' => 'total'],
            ['total' => 10, 'en_reparacion' => -1, 'fuera_servicio' => 0, 'campo' => 'en_reparacion'],
            ['total' => 10, 'en_reparacion' => 0, 'fuera_servicio' => -1, 'campo' => 'fuera_servicio'],
        ] as $caso) {
            try {
                app(StockService::class)->ajustar(
                    $producto,
                    $caso['total'],
                    $caso['en_reparacion'],
                    $caso['fuera_servicio'],
                    'Motivo válido',
                );
                $this->fail('Se esperaba una ValidationException para valores negativos.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($caso['campo'], $e->errors());
            }
        }

        $this->assertSame(10, $producto->fresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_ajustar_rechaza_total_menor_que_las_unidades_no_disponibles(): void
    {
        $producto = Producto::factory()->create([
            'stock_total' => 10,
            'en_reparacion' => 2,
            'fuera_servicio' => 1,
        ]);

        try {
            app(StockService::class)->ajustar($producto, 2, 2, 1, 'Motivo válido');
            $this->fail('Se esperaba una ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total', $e->errors());
        }

        $this->assertSame(10, $producto->fresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_ajustar_rechaza_motivo_vacio_y_ajustes_sin_cambios(): void
    {
        $producto = Producto::factory()->create([
            'stock_total' => 10,
            'en_reparacion' => 0,
            'fuera_servicio' => 0,
        ]);

        try {
            app(StockService::class)->ajustar($producto, 11, 0, 0, '   ');
            $this->fail('Se esperaba una ValidationException por el motivo vacío.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('motivo', $e->errors());
        }

        try {
            app(StockService::class)->ajustar($producto, 10, 0, 0, 'Sin cambios reales');
            $this->fail('Se esperaba una ValidationException por no haber cambios.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total', $e->errors());
            $this->assertStringContainsString('No hubo cambios en el stock', $e->errors()['total'][0]);
        }

        $this->assertSame(10, $producto->fresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
    }
}
