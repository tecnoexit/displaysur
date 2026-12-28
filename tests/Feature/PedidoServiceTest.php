<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Services\DisponibilidadService;
use App\Services\PedidoService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PedidoServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
        // TV-75-4K: 4 totales, 0 en reparación, 0 fuera de servicio.
        $this->producto = Producto::where('codigo', 'TV-75-4K')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(string $salida = '2026-11-10', string $devolucion = '2026-11-12', int $cantidad = 2): array
    {
        return [
            'cliente' => 'Cliente de prueba',
            'evento' => 'Evento de prueba',
            'lugar' => 'Salón Principal',
            'contacto' => 'Juan Pérez · 11 5555-5555',
            'notas' => 'Montaje a las 18 h',
            'fecha_salida' => $salida,
            'fecha_devolucion' => $devolucion,
            'items' => [
                ['productoId' => $this->producto->id, 'cantidad' => $cantidad],
            ],
        ];
    }

    public function test_crear_guarda_un_borrador_con_codigo_y_no_reserva_stock(): void
    {
        $pedido = app(PedidoService::class)->crear($this->datos(), $this->admin);

        $this->assertSame(EstadoPedido::Borrador, $pedido->estado);
        $this->assertMatchesRegularExpression('/^PED-\d{4}-\d{4}$/', $pedido->codigo);
        $this->assertSame($this->admin->id, $pedido->user_id);
        $this->assertSame(1, $pedido->items()->count());
        $this->assertDatabaseHas('pedido_items', [
            'pedido_id' => $pedido->id,
            'producto_id' => $this->producto->id,
            'cantidad' => 2,
        ]);
        $this->assertSame(4, app(DisponibilidadService::class)->disponibleParaIntervalo(
            $this->producto,
            '2026-11-10',
            '2026-11-12',
        ));
    }

    public function test_confirmar_reserva_stock_y_revalida_con_bloqueo_ordenado(): void
    {
        $pedido = app(PedidoService::class)->crear($this->datos(), $this->admin);

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(PedidoService::class)->confirmar($pedido);

        $consultas = collect(DB::getQueryLog())->pluck('query')->all();
        DB::disableQueryLog();

        $this->assertSame(EstadoPedido::Confirmado, $pedido->refresh()->estado);
        $this->assertStringContainsString('for update', implode(' ', $consultas));
        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => str_contains(strtolower($sql), 'productos')
                    && str_contains(strtolower($sql), 'for update')
                    && str_contains(strtolower($sql), 'order by'),
            ),
            'El pedido debe bloquear los productos afectados ordenados por ID.',
        );

        $this->assertSame(2, app(DisponibilidadService::class)->disponibleParaIntervalo(
            $this->producto,
            '2026-11-10',
            '2026-11-12',
        ));
    }

    public function test_no_se_sobrerreserva_un_producto_en_un_mismo_intervalo(): void
    {
        $servicio = app(PedidoService::class);
        $antes = Pedido::count();
        $primero = $servicio->crear($this->datos(cantidad: 3), $this->admin);
        $servicio->confirmar($primero);

        try {
            $servicio->crear($this->datos('2026-11-11', '2026-11-13', cantidad: 2), $this->admin);
            $this->fail('Se esperaba una ValidationException por falta de stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.0.cantidad', $e->errors());
            $this->assertStringContainsString('TV LED 75', $e->errors()['items.0.cantidad'][0]);
        }

        $this->assertSame($antes + 1, Pedido::count());
    }

    public function test_se_permite_reutilizar_unidades_el_dia_de_la_devolucion(): void
    {
        $servicio = app(PedidoService::class);
        $antes = Pedido::where('estado', EstadoPedido::Confirmado)->count();
        $primero = $servicio->crear($this->datos('2026-11-10', '2026-11-12', cantidad: 3), $this->admin);
        $servicio->confirmar($primero);

        $segundo = $servicio->crear($this->datos('2026-11-12', '2026-11-14', cantidad: 3), $this->admin);
        $servicio->confirmar($segundo);

        $this->assertSame($antes + 2, Pedido::where('estado', EstadoPedido::Confirmado)->count());
    }

    public function test_confirmar_falla_si_el_stock_bajo_entre_la_creacion_y_la_confirmacion(): void
    {
        $servicio = app(PedidoService::class);
        $pedido = $servicio->crear($this->datos(cantidad: 3), $this->admin);

        app(StockService::class)->ajustar($this->producto, 2, 0, 0, 'Dos unidades enviadas a reparación', $this->admin);

        try {
            $servicio->confirmar($pedido);
            $this->fail('Se esperaba una ValidationException al confirmar con stock insuficiente.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.0.cantidad', $e->errors());
        }

        $this->assertSame(EstadoPedido::Borrador, $pedido->refresh()->estado);
    }

    public function test_editar_excluye_las_propias_unidades_del_pedido(): void
    {
        $servicio = app(PedidoService::class);
        $pedido = $servicio->crear($this->datos(cantidad: 3), $this->admin);
        $servicio->confirmar($pedido);

        $actualizado = $servicio->actualizar($pedido, $this->datos('2026-11-11', '2026-11-13', cantidad: 4));

        $this->assertSame(4, $actualizado->items()->first()->cantidad);
        $this->assertSame('2026-11-11', $actualizado->fecha_salida->toDateString());
    }

    public function test_no_se_puede_editar_un_pedido_preparado_o_en_evento(): void
    {
        $servicio = app(PedidoService::class);
        $pedido = $servicio->crear($this->datos(), $this->admin);
        $servicio->confirmar($pedido);
        $servicio->preparar($pedido);

        try {
            $servicio->actualizar($pedido, $this->datos());
            $this->fail('Se esperaba una ValidationException al editar un pedido preparado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
        }
    }

    public function test_transiciones_de_estado_y_sus_validaciones(): void
    {
        $servicio = app(PedidoService::class);
        $pedido = $servicio->crear($this->datos(), $this->admin);

        try {
            $servicio->despachar($pedido);
            $this->fail('No se puede despachar un borrador.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
        }

        $servicio->confirmar($pedido);

        try {
            $servicio->confirmar($pedido);
            $this->fail('No se puede confirmar dos veces.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
        }

        $servicio->preparar($pedido);
        $this->assertSame(EstadoPedido::Preparado, $pedido->refresh()->estado);

        try {
            $servicio->cancelar($pedido);
            $this->fail('No se puede cancelar un pedido preparado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
        }

        $servicio->despachar($pedido);
        $this->assertSame(EstadoPedido::EnEvento, $pedido->refresh()->estado);
    }

    public function test_cancelar_libera_la_reserva(): void
    {
        $servicio = app(PedidoService::class);
        $pedido = $servicio->crear($this->datos(cantidad: 3), $this->admin);
        $servicio->confirmar($pedido);

        $this->assertSame(1, app(DisponibilidadService::class)->disponibleParaIntervalo(
            $this->producto,
            '2026-11-10',
            '2026-11-12',
        ));

        $servicio->cancelar($pedido);

        $this->assertSame(EstadoPedido::Cancelado, $pedido->refresh()->estado);
        $this->assertSame(4, app(DisponibilidadService::class)->disponibleParaIntervalo(
            $this->producto,
            '2026-11-10',
            '2026-11-12',
        ));
    }

    public function test_rechaza_fechas_invalidas_y_productos_duplicados(): void
    {
        $servicio = app(PedidoService::class);

        try {
            $servicio->crear($this->datos('2026-11-12', '2026-11-12'), $this->admin);
            $this->fail('La devolución debe ser posterior a la salida.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('fecha_devolucion', $e->errors());
        }

        $datos = $this->datos();
        $datos['items'][] = $datos['items'][0];

        try {
            $servicio->crear($datos, $this->admin);
            $this->fail('No se puede repetir un producto en el mismo pedido.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.1.productoId', $e->errors());
        }
    }
}
