<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\DisponibilidadService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisponibilidadServiceTest extends TestCase
{
    use RefreshDatabase;

    private function producto(int $total = 10, int $enReparacion = 1, int $fueraServicio = 1): Producto
    {
        return Producto::factory()->create([
            'stock_total' => $total,
            'en_reparacion' => $enReparacion,
            'fuera_servicio' => $fueraServicio,
        ]);
    }

    private function pedido(EstadoPedido $estado, string $salida, string $devolucion, array $items): Pedido
    {
        $pedido = Pedido::factory()->enEstado($estado)->conFechas($salida, $devolucion)->create();

        foreach ($items as $productoId => $datos) {
            $pedido->items()->create(['producto_id' => $productoId] + $datos);
        }

        return $pedido;
    }

    public function test_sin_pedidos_el_disponible_es_el_fisico(): void
    {
        $producto = $this->producto(10, 2, 1);
        $servicio = app(DisponibilidadService::class);

        $this->assertSame(7, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-15'));
        $this->assertSame([0, 0], $servicio->compromisos($producto));
    }

    public function test_el_intervalo_es_semiabierto_y_permite_reutilizar_unidades_el_mismo_dia(): void
    {
        $producto = $this->producto(10, 1, 1); // C = 8
        $this->pedido(EstadoPedido::Confirmado, '2026-10-10', '2026-10-12', [$producto->id => ['cantidad' => 6]]);
        $this->pedido(EstadoPedido::Confirmado, '2026-10-12', '2026-10-14', [$producto->id => ['cantidad' => 6]]);

        $servicio = app(DisponibilidadService::class);

        $this->assertSame(2, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-12'));
        $this->assertSame(2, $servicio->disponibleParaIntervalo($producto, '2026-10-12', '2026-10-14'));
        $this->assertSame(2, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-14'));
    }

    public function test_el_disponible_respeta_el_pico_de_demanda_solapado(): void
    {
        $producto = $this->producto(10, 0, 0);
        $this->pedido(EstadoPedido::Confirmado, '2026-10-10', '2026-10-14', [$producto->id => ['cantidad' => 4]]);
        $this->pedido(EstadoPedido::Preparado, '2026-10-11', '2026-10-13', [$producto->id => ['cantidad' => 3]]);

        $servicio = app(DisponibilidadService::class);

        // El pico del 11 al 13 es 7, por lo que quedan 3 libres.
        $this->assertSame(3, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-14'));
        $this->assertSame(3, $servicio->disponibleParaIntervalo($producto, '2026-10-11', '2026-10-13'));
        // Del 13 al 14 solo queda el primer pedido: 4, quedan 6 libres.
        $this->assertSame(6, $servicio->disponibleParaIntervalo($producto, '2026-10-13', '2026-10-14'));
        $this->assertSame(10, $servicio->disponibleParaIntervalo($producto, '2026-10-20', '2026-10-22'));
    }

    public function test_borradores_y_cancelados_no_comprometen_stock(): void
    {
        $producto = $this->producto(10, 0, 0);
        $this->pedido(EstadoPedido::Borrador, '2026-10-10', '2026-10-12', [$producto->id => ['cantidad' => 8]]);
        $this->pedido(EstadoPedido::Cancelado, '2026-10-10', '2026-10-12', [$producto->id => ['cantidad' => 8]]);

        $this->assertSame(10, app(DisponibilidadService::class)->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-12'));
    }

    public function test_los_pedidos_en_evento_restan_apartado_sin_importar_las_fechas(): void
    {
        $producto = $this->producto(10, 1, 1); // C = 8
        $this->pedido(EstadoPedido::EnEvento, '2026-01-01', '2026-01-02', [$producto->id => ['cantidad' => 5]]);

        $servicio = app(DisponibilidadService::class);
        $detalle = $servicio->detalleParaIntervalo($producto, '2026-12-01', '2026-12-05');

        $this->assertSame(8, $detalle['disponible_fisico']);
        $this->assertSame(5, $detalle['apartado']);
        $this->assertSame(0, $detalle['pico_intervalo']);
        $this->assertSame(3, $detalle['disponible']);
    }

    public function test_se_puede_excluir_un_pedido_al_calcular_la_disponibilidad(): void
    {
        $producto = $this->producto(10, 0, 0);
        $propio = $this->pedido(EstadoPedido::Confirmado, '2026-10-10', '2026-10-12', [$producto->id => ['cantidad' => 6]]);
        $otro = $this->pedido(EstadoPedido::Confirmado, '2026-10-10', '2026-10-12', [$producto->id => ['cantidad' => 2]]);

        $servicio = app(DisponibilidadService::class);

        $this->assertSame(2, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-12'));
        $this->assertSame(8, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-12', $propio->id));
        $this->assertSame(4, $servicio->disponibleParaIntervalo($producto, '2026-10-10', '2026-10-12', $otro->id));
    }

    public function test_el_resumen_de_stock_cumple_la_invariante_con_pedidos_activos(): void
    {
        $producto = $this->producto(10, 1, 1); // C = 8
        $this->pedido(EstadoPedido::EnEvento, now()->subDays(2)->toDateString(), now()->addDay()->toDateString(), [$producto->id => ['cantidad' => 3]]);
        $this->pedido(EstadoPedido::Confirmado, now()->addDays(2)->toDateString(), now()->addDays(4)->toDateString(), [$producto->id => ['cantidad' => 5]]);
        $this->pedido(EstadoPedido::Preparado, now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString(), [$producto->id => ['cantidad' => 2]]);

        $resumen = app(StockService::class)->resumen($producto->refresh());

        $this->assertSame(8, $resumen['disponible_fisico']);
        $this->assertSame(3, $resumen['apartado']);
        $this->assertSame(5, $resumen['reservado']);
        $this->assertSame(0, $resumen['disponible']);
        $this->assertSame(
            $resumen['total'],
            $resumen['en_reparacion']
                + $resumen['fuera_servicio']
                + $resumen['apartado']
                + $resumen['reservado']
                + $resumen['disponible'],
        );
    }

    public function test_los_traslados_directos_no_consumen_dos_veces_el_stock(): void
    {
        $producto = $this->producto(10, 0, 0);
        $origen = $this->pedido(EstadoPedido::EnEvento, now()->subDay()->toDateString(), now()->addDay()->toDateString(), [
            $producto->id => ['cantidad' => 4, 'cantidad_transferida' => 3],
        ]);
        $destino = $this->pedido(EstadoPedido::Confirmado, now()->addDay()->toDateString(), now()->addDays(3)->toDateString(), [
            $producto->id => ['cantidad' => 4, 'cantidad_trasladada' => 3],
        ]);

        $detalle = app(DisponibilidadService::class)->detalleParaIntervalo(
            $producto,
            now()->addDay()->toDateString(),
            now()->addDays(3)->toDateString(),
        );

        // A = 1 pendiente del origen + 3 trasladadas al destino = 4.
        // Pico del destino = 4 - 3 = 1. Disponible = 10 - 4 - 1 = 5.
        $this->assertSame(4, $detalle['apartado']);
        $this->assertSame(1, $detalle['pico_intervalo']);
        $this->assertSame(5, $detalle['disponible']);
        $this->assertSame(1, $origen->items->first()->pendienteDeDevolucion());
    }
}
