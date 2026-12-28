<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Services\DisponibilidadService;
use Database\Seeders\PedidosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidosDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_pedidos_demo_en_varios_estados_y_es_idempotente(): void
    {
        $this->seed();

        $this->assertSame(4, Pedido::count());
        $this->assertSame(1, Pedido::where('estado', EstadoPedido::Confirmado)->count());
        $this->assertSame(1, Pedido::where('estado', EstadoPedido::Preparado)->count());
        $this->assertSame(1, Pedido::where('estado', EstadoPedido::Borrador)->count());
        $this->assertSame(1, Pedido::where('estado', EstadoPedido::EnEvento)->count());

        $confirmado = Pedido::where('estado', EstadoPedido::Confirmado)->firstOrFail();
        $this->assertGreaterThan(0, $confirmado->items()->count());

        (new PedidosDemoSeeder())->run();

        $this->assertSame(4, Pedido::count());
        $cable = \App\Models\Producto::where('codigo', 'CAB-XLR10')->firstOrFail();

        // 4 unidades en_evento (apartado) y 6 confirmadas para el congreso (pico futuro).
        $this->assertSame([4, 6], app(DisponibilidadService::class)->compromisos($cable));
    }
}
