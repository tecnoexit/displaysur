<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TrasladoDirecto;
use App\Models\User;
use App\Services\DevolucionService;
use App\Services\DisponibilidadService;
use App\Services\PedidoService;
use Database\Seeders\RolesYPermisosSeeder;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TrasladoDirectoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $deposito;

    private int $secuencia = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Solo roles y usuarios demo: los pedidos y productos los arma cada test.
        $this->seed([RolesYPermisosSeeder::class, UsuariosDemoSeeder::class]);
        $this->admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
        $this->deposito = User::where('email', 'deposito@displaysur.com.ar')->firstOrFail();
    }

    private function producto(int $total = 10, int $enReparacion = 0, int $fueraServicio = 0, string $nombre = 'Equipo de prueba'): Producto
    {
        $this->secuencia++;

        return Producto::factory()->create([
            'nombre' => $nombre,
            'codigo' => 'TR-'.str_pad((string) $this->secuencia, 3, '0', STR_PAD_LEFT),
            'stock_total' => $total,
            'en_reparacion' => $enReparacion,
            'fuera_servicio' => $fueraServicio,
        ]);
    }

    /**
     * @param  array<int, int|array<string, int>>  $items
     */
    private function pedido(
        EstadoPedido $estado,
        string $salida,
        string $devolucion,
        array $items,
        string $cliente = 'Cliente de prueba',
    ): Pedido {
        $pedido = Pedido::factory()->enEstado($estado)->conFechas($salida, $devolucion)->create([
            'cliente' => $cliente,
            'evento' => 'Evento de prueba',
            'user_id' => $this->admin->id,
        ]);

        foreach ($items as $productoId => $valor) {
            $atributos = is_array($valor) ? $valor : ['cantidad' => $valor];
            $pedido->items()->create($atributos + ['producto_id' => $productoId]);
        }

        return $pedido->fresh('items.producto');
    }

    public function test_traslado_parcial_mueve_unidades_entre_pedidos_sin_tocar_stock_ni_estado(): void
    {
        $producto = $this->producto(10);
        $origen = $this->pedido(EstadoPedido::EnEvento, now()->subDays(3)->toDateString(), now()->addDays(2)->toDateString(), [$producto->id => 4], 'Origen SRL');
        $destino = $this->pedido(EstadoPedido::Confirmado, now()->addDays(3)->toDateString(), now()->addDays(5)->toDateString(), [$producto->id => 3], 'Destino SRL');
        $itemOrigen = $origen->items->firstOrFail();
        $itemDestino = $destino->items->firstOrFail();

        $traslado = app(DevolucionService::class)->registrarTraslado(
            $origen,
            $itemOrigen,
            $destino,
            2,
            false,
            $this->deposito,
            'Entregar en el hall del hotel',
        );

        $this->assertSame($origen->id, $traslado->pedido_origen_id);
        $this->assertSame($destino->id, $traslado->pedido_destino_id);
        $this->assertSame($itemOrigen->id, $traslado->pedido_item_origen_id);
        $this->assertSame($itemDestino->id, $traslado->pedido_item_destino_id);
        $this->assertSame($producto->id, $traslado->producto_id);
        $this->assertSame(2, $traslado->cantidad);
        $this->assertSame(now()->toDateString(), $traslado->fecha->toDateString());
        $this->assertFalse($traslado->mismo_dia);
        $this->assertSame('Entregar en el hall del hotel', $traslado->notas);
        $this->assertSame($this->deposito->id, $traslado->user_id);
        $this->assertSame(1, TrasladoDirecto::count());

        $itemOrigen->refresh();
        $itemDestino->refresh();
        $origen->refresh();
        $destino->refresh();
        $producto->refresh();

        $this->assertSame(2, $itemOrigen->cantidad_transferida);
        $this->assertSame(0, $itemOrigen->cantidad_devuelta);
        $this->assertSame(2, $itemOrigen->pendienteDeDevolucion());

        $this->assertSame(2, $itemDestino->cantidad_trasladada);
        $this->assertSame(3, $itemDestino->cantidad);
        $this->assertSame(1, $itemDestino->necesidadDesdeDeposito());

        $this->assertSame(EstadoPedido::EnEvento, $origen->estado);
        $this->assertSame(EstadoPedido::Confirmado, $destino->estado);
        $this->assertSame(2, $origen->pendienteDeDevolucion());
        $this->assertSame(2, $origen->unidadesTransferidas());
        $this->assertSame(2, $destino->unidadesTrasladadas());

        // El stock no se mueve y no se generan movimientos ni incidencias.
        $this->assertSame(10, $producto->stock_total);
        $this->assertSame(0, $producto->en_reparacion);
        $this->assertSame(0, $producto->fuera_servicio);
        $this->assertSame(0, $producto->movimientos()->count());
        $this->assertSame(0, $producto->incidencias()->count());

        // Relaciones de ambos pedidos y del producto.
        $this->assertCount(1, $origen->trasladosEnviados);
        $this->assertCount(0, $origen->trasladosRecibidos);
        $this->assertCount(1, $destino->trasladosRecibidos);
        $this->assertCount(0, $destino->trasladosEnviados);
        $this->assertSame(1, $producto->trasladosDirectos()->count());
        $this->assertSame($destino->id, $traslado->pedidoDestino->id);
        $this->assertSame($origen->id, $traslado->pedidoOrigen->id);
        $this->assertSame($producto->id, $traslado->producto->id);
        $this->assertSame($this->deposito->id, $traslado->usuario->id);
    }

    public function test_el_origen_se_cierra_automaticamente_cuando_no_quedan_unidades_pendientes(): void
    {
        $producto = $this->producto(10);
        $origen = $this->pedido(EstadoPedido::EnEvento, now()->subDays(2)->toDateString(), now()->addDay()->toDateString(), [$producto->id => 3]);
        $destino = $this->pedido(EstadoPedido::Preparado, now()->addDays(2)->toDateString(), now()->addDays(4)->toDateString(), [$producto->id => 3]);
        $itemOrigen = $origen->items->firstOrFail();
        $itemDestino = $destino->items->firstOrFail();

        $traslado = app(DevolucionService::class)->registrarTraslado(
            $origen,
            $itemOrigen->id,
            $destino,
            3,
            false,
            $this->admin,
        );

        $origen->refresh();
        $itemOrigen->refresh();
        $itemDestino->refresh();
        $destino->refresh();

        $this->assertFalse($traslado->mismo_dia);
        $this->assertNull($traslado->notas);
        $this->assertSame(EstadoPedido::Cerrado, $origen->estado);
        $this->assertSame(0, $origen->pendienteDeDevolucion());
        $this->assertSame(3, $itemOrigen->cantidad_transferida);
        $this->assertSame(0, $itemOrigen->pendienteDeDevolucion());
        $this->assertSame(EstadoPedido::Preparado, $destino->estado);
        $this->assertSame(3, $itemDestino->cantidad_trasladada);
        $this->assertSame(0, $itemDestino->necesidadDesdeDeposito());
        $this->assertSame(10, $producto->refresh()->stock_total);
    }

    public function test_traslado_el_mismo_dia_exige_confirmacion_explicita(): void
    {
        $producto = $this->producto(10);
        $hoy = now();
        $origen = $this->pedido(EstadoPedido::EnEvento, $hoy->copy()->subDays(2)->toDateString(), $hoy->copy()->addDays(2)->toDateString(), [$producto->id => 4]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(2)->toDateString(), $hoy->copy()->addDays(4)->toDateString(), [$producto->id => 2]);
        $itemOrigen = $origen->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        $this->assertTrue($servicio->esMismoDia($origen, $destino));

        try {
            $servicio->registrarTraslado($origen, $itemOrigen, $destino, 1, false, $this->admin);
            $this->fail('Se esperaba una ValidationException por traslado el mismo día sin confirmar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('confirmacion', $e->errors());
            $this->assertStringContainsString('mismo día', $e->errors()['confirmacion'][0]);
            $this->assertStringContainsString('Confirmá', $e->errors()['confirmacion'][0]);
        }

        // Sin confirmación no se modificó nada.
        $this->assertSame(0, TrasladoDirecto::count());
        $this->assertSame(0, $itemOrigen->refresh()->cantidad_transferida);
        $this->assertSame(0, $destino->items()->firstOrFail()->cantidad_trasladada);
        $this->assertSame(EstadoPedido::EnEvento, $origen->refresh()->estado);

        // Con confirmación se registra y queda marcado como mismo día.
        $traslado = $servicio->registrarTraslado($origen, $itemOrigen, $destino, 2, true, $this->admin, 'Viaja directo al otro salón');

        $this->assertTrue($traslado->mismo_dia);
        $this->assertSame(2, $itemOrigen->refresh()->cantidad_transferida);
        $this->assertSame(2, $destino->items()->firstOrFail()->cantidad_trasladada);
        $this->assertSame(EstadoPedido::EnEvento, $origen->refresh()->estado);
    }

    public function test_es_mismo_dia_es_falso_cuando_el_destino_sale_en_otra_fecha(): void
    {
        $producto = $this->producto(10);
        $hoy = now();
        $origen = $this->pedido(EstadoPedido::EnEvento, $hoy->copy()->subDays(2)->toDateString(), $hoy->copy()->addDays(2)->toDateString(), [$producto->id => 2]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 2]);

        $this->assertFalse(app(DevolucionService::class)->esMismoDia($origen, $destino));
    }

    public function test_valida_origen_destino_equipo_cantidades_y_notas(): void
    {
        $producto = $this->producto(10, nombre: 'Micrófono inalámbrico');
        $otro = $this->producto(10, nombre: 'Parlante');
        $hoy = now();
        $salida = $hoy->copy()->subDays(3)->toDateString();
        $devolucion = $hoy->copy()->addDays(2)->toDateString();

        $origen = $this->pedido(EstadoPedido::EnEvento, $salida, $devolucion, [
            $producto->id => 3,
            $otro->id => ['cantidad' => 1, 'cantidad_devuelta' => 1],
        ]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 2]);
        $destinoSinProducto = $this->pedido(EstadoPedido::Preparado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$otro->id => 1]);
        $borrador = $this->pedido(EstadoPedido::Borrador, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 2]);
        $enEvento = $this->pedido(EstadoPedido::EnEvento, $salida, $devolucion, [$producto->id => 2]);
        $cancelado = $this->pedido(EstadoPedido::Cancelado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 2]);
        $origenConfirmado = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 2]);

        $item = $origen->items->firstWhere('producto_id', $producto->id);
        $itemOtro = $origen->items->firstWhere('producto_id', $otro->id);
        $servicio = app(DevolucionService::class);

        $casos = [
            'cantidad cero' => [fn () => $servicio->registrarTraslado($origen, $item, $destino, 0, false, $this->admin), 'cantidad', 'al menos una unidad'],
            'mismo pedido' => [fn () => $servicio->registrarTraslado($origen, $item, $origen, 1, false, $this->admin), 'destino', 'distinto del pedido origen'],
            'origen no en evento' => [fn () => $servicio->registrarTraslado($origenConfirmado, $origenConfirmado->items->first(), $destino, 1, false, $this->admin), 'origen', 'pedidos en evento'],
            'destino borrador' => [fn () => $servicio->registrarTraslado($origen, $item, $borrador, 1, false, $this->admin), 'destino', 'confirmado o preparado'],
            'destino cancelado' => [fn () => $servicio->registrarTraslado($origen, $item, $cancelado, 1, false, $this->admin), 'destino', 'confirmado o preparado'],
            'destino en evento' => [fn () => $servicio->registrarTraslado($origen, $item, $enEvento, 1, false, $this->admin), 'destino', 'confirmado o preparado'],
            'item inexistente' => [fn () => $servicio->registrarTraslado($origen, 999999, $destino, 1, false, $this->admin), 'itemOrigen', 'Elegí un equipo del pedido origen'],
            'item de otro pedido' => [fn () => $servicio->registrarTraslado($origen, $destino->items->first()->id, $destino, 1, false, $this->admin), 'itemOrigen', 'Elegí un equipo del pedido origen'],
            'destino sin el producto' => [fn () => $servicio->registrarTraslado($origen, $item, $destinoSinProducto, 1, false, $this->admin), 'destino', 'no incluye Micrófono inalámbrico'],
            'supera pendiente del origen' => [fn () => $servicio->registrarTraslado($origen, $item, $destino, 4, false, $this->admin), 'cantidad', 'Solo quedan 3 unidades pendientes de Micrófono inalámbrico'],
            'origen sin pendientes' => [fn () => $servicio->registrarTraslado($origen, $itemOtro, $destinoSinProducto, 1, false, $this->admin), 'cantidad', 'no tiene unidades pendientes de Parlante'],
            'notas demasiado largas' => [fn () => $servicio->registrarTraslado($origen, $item, $destino, 1, false, $this->admin, str_repeat('a', 501)), 'notas', '500 caracteres'],
        ];

        foreach ($casos as $nombre => [$intento, $campo, $texto]) {
            try {
                $intento();
                $this->fail("Se esperaba una ValidationException para el caso: {$nombre}.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($campo, $e->errors(), "Caso '{$nombre}': falta el error en '{$campo}'.");
                $this->assertStringContainsString($texto, $e->errors()[$campo][0], "Caso '{$nombre}': mensaje inesperado.");
            }
        }

        // Nada de lo anterior modificó pedidos, items, stock ni traslados.
        $this->assertSame(0, TrasladoDirecto::count());
        $this->assertSame(0, $item->refresh()->cantidad_transferida);
        $this->assertSame(0, $itemOtro->refresh()->cantidad_transferida);
        $this->assertSame(0, $destino->items()->firstOrFail()->cantidad_trasladada);
        $this->assertSame(0, $destinoSinProducto->items()->firstOrFail()->cantidad_trasladada);
        $this->assertSame(EstadoPedido::EnEvento, $origen->refresh()->estado);
        $this->assertSame(EstadoPedido::Confirmado, $destino->refresh()->estado);
        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_limita_la_cantidad_a_la_necesidad_del_destino(): void
    {
        $producto = $this->producto(10);
        $hoy = now();
        $origen = $this->pedido(EstadoPedido::EnEvento, $hoy->copy()->subDays(3)->toDateString(), $hoy->copy()->addDays(2)->toDateString(), [$producto->id => 4]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 3]);
        $itemOrigen = $origen->items->firstOrFail();
        $itemDestino = $destino->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        $servicio->registrarTraslado($origen, $itemOrigen, $destino, 2, false, $this->admin);

        $this->assertSame(1, $itemDestino->refresh()->necesidadDesdeDeposito());

        try {
            $servicio->registrarTraslado($origen, $itemOrigen, $destino, 2, false, $this->admin);
            $this->fail('Se esperaba error por superar la necesidad del destino.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cantidad', $e->errors());
            $this->assertStringContainsString('solo necesita 1 unidad', $e->errors()['cantidad'][0]);
        }

        // Se completa la necesidad con 1 unidad más.
        $servicio->registrarTraslado($origen, $itemOrigen, $destino, 1, false, $this->admin);

        $this->assertSame(0, $itemDestino->refresh()->necesidadDesdeDeposito());
        $this->assertSame(3, $itemDestino->cantidad_trasladada);
        $this->assertSame(3, $itemOrigen->refresh()->cantidad_transferida);
        $this->assertSame(1, $itemOrigen->pendienteDeDevolucion());
        $this->assertSame(2, TrasladoDirecto::count());

        try {
            $servicio->registrarTraslado($origen, $itemOrigen, $destino, 1, false, $this->admin);
            $this->fail('Se esperaba error porque el destino ya tiene cubiertas sus unidades.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cantidad', $e->errors());
            $this->assertStringContainsString('ya tiene cubiertas todas las unidades', $e->errors()['cantidad'][0]);
        }

        $this->assertSame(2, TrasladoDirecto::count());
        // El stock total no cambió: sigue en 10.
        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_el_traslado_no_descuenta_dos_veces_la_disponibilidad(): void
    {
        $producto = $this->producto(10);
        $hoy = now()->startOfDay();
        $salidaDestino = $hoy->copy()->addDay();
        $devolucionDestino = $hoy->copy()->addDays(3);

        $origen = $this->pedido(EstadoPedido::EnEvento, $hoy->copy()->subDays(3)->toDateString(), $salidaDestino->toDateString(), [$producto->id => 4]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $salidaDestino->toDateString(), $devolucionDestino->toDateString(), [$producto->id => 3]);
        $itemOrigen = $origen->items->firstOrFail();

        $disponibilidad = app(DisponibilidadService::class);

        // Antes del traslado: 4 en evento + pico de 3 del destino en sus fechas.
        $this->assertSame([4, 3], $disponibilidad->compromisos($producto));
        $this->assertSame(
            ['disponible_fisico' => 10, 'apartado' => 4, 'pico_intervalo' => 3, 'disponible' => 3],
            $disponibilidad->detalleParaIntervalo($producto, $salidaDestino, $devolucionDestino),
        );

        // La salida del destino coincide con la devolución del origen: es un traslado el mismo día.
        $servicio = app(DevolucionService::class);
        $servicio->registrarTraslado($origen, $itemOrigen, $destino, 2, true, $this->admin);

        // Tras el traslado: el origen debe 2 y el destino ya tiene 2 trasladadas (apartado sigue en 4);
        // el destino solo necesita 1 más desde el depósito.
        $this->assertSame([4, 1], $disponibilidad->compromisos($producto));
        $this->assertSame(
            ['disponible_fisico' => 10, 'apartado' => 4, 'pico_intervalo' => 1, 'disponible' => 5],
            $disponibilidad->detalleParaIntervalo($producto, $salidaDestino, $devolucionDestino),
        );

        $servicio->registrarTraslado($origen, $itemOrigen, $destino, 1, true, $this->admin);

        // Traslado completo: el destino ya no demanda stock del depósito y el apartado total no cambia.
        $this->assertSame([4, 0], $disponibilidad->compromisos($producto));
        $this->assertSame(
            ['disponible_fisico' => 10, 'apartado' => 4, 'pico_intervalo' => 0, 'disponible' => 6],
            $disponibilidad->detalleParaIntervalo($producto, $salidaDestino, $devolucionDestino),
        );
        $this->assertSame(10, $producto->refresh()->stock_total);

        // Otro pedido puede reservar las 6 unidades libres en esas fechas, no más.
        $this->assertSame(6, $disponibilidad->disponibleParaIntervalo($producto, $salidaDestino, $devolucionDestino));
        $this->assertSame(6, $disponibilidad->disponibleParaIntervalo($producto, $salidaDestino->copy()->addDay(), $devolucionDestino->copy()->addDay()));
        $this->assertSame(6, $disponibilidad->disponibleParaIntervalo($producto, $salidaDestino, $devolucionDestino->copy()->addDays(5)));
    }

    public function test_no_se_puede_cancelar_ni_quitar_o_reducir_equipos_recibidos_por_traslado(): void
    {
        $producto = $this->producto(10, nombre: 'Televisor 55');
        $otro = $this->producto(10, nombre: 'Cable HDMI');
        $hoy = now();
        $origen = $this->pedido(EstadoPedido::EnEvento, $hoy->copy()->subDays(3)->toDateString(), $hoy->copy()->addDays(2)->toDateString(), [$producto->id => 4]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 3]);
        $itemOrigen = $origen->items->firstOrFail();
        $itemDestino = $destino->items->firstOrFail();

        app(DevolucionService::class)->registrarTraslado($origen, $itemOrigen, $destino, 2, false, $this->admin);

        $pedidos = app(PedidoService::class);

        $datos = [
            'cliente' => $destino->cliente,
            'evento' => $destino->evento,
            'lugar' => $destino->lugar,
            'contacto' => $destino->contacto,
            'notas' => $destino->notas,
            'fecha_salida' => $destino->fecha_salida->toDateString(),
            'fecha_devolucion' => $destino->fecha_devolucion->toDateString(),
            'items' => [
                ['productoId' => $producto->id, 'cantidad' => 3],
            ],
        ];

        try {
            $pedidos->cancelar($destino);
            $this->fail('No se puede cancelar un pedido con equipos recibidos por traslado directo.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
            $this->assertSame('No se puede cancelar un pedido que recibió equipos por traslado directo.', $e->errors()['estado'][0]);
        }

        $this->assertSame(EstadoPedido::Confirmado, $destino->refresh()->estado);

        // Reducir la cantidad por debajo de las unidades recibidas.
        $reducido = $datos;
        $reducido['items'][0]['cantidad'] = 1;

        try {
            $pedidos->actualizar($destino, $reducido);
            $this->fail('No se puede reducir la cantidad por debajo de las unidades recibidas por traslado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.0.cantidad', $e->errors());
            $this->assertStringContainsString('no puede ser menor que las 2 unidades recibidas por traslado directo', $e->errors()['items.0.cantidad'][0]);
            $this->assertStringContainsString('Televisor 55', $e->errors()['items.0.cantidad'][0]);
        }

        $this->assertSame(3, $itemDestino->refresh()->cantidad);
        $this->assertSame(2, $itemDestino->cantidad_trasladada);

        // Quitar el equipo recibido del pedido.
        $sinProducto = $datos;
        $sinProducto['items'] = [
            ['productoId' => $otro->id, 'cantidad' => 1],
        ];

        try {
            $pedidos->actualizar($destino, $sinProducto);
            $this->fail('No se puede quitar un equipo recibido por traslado directo.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
            $this->assertStringContainsString('No podés quitar Televisor 55', $e->errors()['items'][0]);
            $this->assertStringContainsString('2 unidades recibidas por traslado directo', $e->errors()['items'][0]);
        }

        $this->assertSame(1, $destino->items()->count());
        $this->assertSame($producto->id, $destino->items()->firstOrFail()->producto_id);

        // Editar respetando lo recibido sí funciona y conserva cantidad_trasladada.
        $valido = $datos;
        $valido['fecha_devolucion'] = $hoy->copy()->addDays(6)->toDateString();
        $valido['items'][0]['cantidad'] = 4;

        $actualizado = $pedidos->actualizar($destino, $valido);

        $this->assertSame(4, $actualizado->items()->firstOrFail()->cantidad);
        $this->assertSame(2, $actualizado->items()->firstOrFail()->cantidad_trasladada);
        $this->assertSame($hoy->copy()->addDays(6)->toDateString(), $actualizado->fecha_devolucion->toDateString());

        // Un pedido confirmado sin traslados se puede cancelar normalmente.
        $comun = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 1]);

        $this->assertSame(EstadoPedido::Cancelado, $pedidos->cancelar($comun)->estado);
    }

    public function test_el_traslado_bloquea_producto_y_pedidos_con_for_update_ordenado(): void
    {
        $producto = $this->producto(10);
        $hoy = now();
        $origen = $this->pedido(EstadoPedido::EnEvento, $hoy->copy()->subDays(3)->toDateString(), $hoy->copy()->addDays(2)->toDateString(), [$producto->id => 3]);
        $destino = $this->pedido(EstadoPedido::Confirmado, $hoy->copy()->addDays(3)->toDateString(), $hoy->copy()->addDays(5)->toDateString(), [$producto->id => 2]);
        $itemOrigen = $origen->items->firstOrFail();

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(DevolucionService::class)->registrarTraslado($origen, $itemOrigen, $destino, 1, false, $this->admin);

        $consultas = collect(DB::getQueryLog())->pluck('query')->map(fn ($sql) => strtolower($sql))->all();
        DB::disableQueryLog();

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => str_contains($sql, 'productos')
                    && str_contains($sql, 'for update')
                    && str_contains($sql, 'order by'),
            ),
            'El traslado debe bloquear el producto afectado.',
        );

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => (bool) preg_match('/from\s+[`\"]?pedidos[`\"]?\s+where/', $sql)
                    && str_contains($sql, 'for update')
                    && str_contains($sql, 'order by'),
            ),
            'El traslado debe bloquear ambos pedidos ordenados por ID.',
        );

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => str_contains($sql, 'pedido_items')
                    && str_contains($sql, 'for update')
                    && str_contains($sql, 'order by'),
            ),
            'El traslado debe bloquear los items de ambos pedidos ordenados por ID.',
        );
    }
}
