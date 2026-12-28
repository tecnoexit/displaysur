<?php

namespace Tests\Feature;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use App\Enums\TipoIncidencia;
use App\Enums\TipoMovimiento;
use App\Models\Incidencia;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TrasladoDirecto;
use App\Models\User;
use App\Services\DevolucionService;
use Database\Seeders\RolesYPermisosSeeder;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DevolucionServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $deposito;

    private int $secuencia = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Solo roles y usuarios demo: los pedidos, productos e incidencias los arma cada test.
        $this->seed([RolesYPermisosSeeder::class, UsuariosDemoSeeder::class]);
        $this->admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
        $this->deposito = User::where('email', 'deposito@displaysur.com.ar')->firstOrFail();
    }

    private function producto(int $total = 10, int $enReparacion = 0, int $fueraServicio = 0, string $nombre = 'Equipo de prueba'): Producto
    {
        $this->secuencia++;

        return Producto::factory()->create([
            'nombre' => $nombre,
            'codigo' => 'EQ-'.str_pad((string) $this->secuencia, 3, '0', STR_PAD_LEFT),
            'stock_total' => $total,
            'en_reparacion' => $enReparacion,
            'fuera_servicio' => $fueraServicio,
        ]);
    }

    /**
     * @param  array<int, int|array<string, int>>  $items
     */
    private function pedido(EstadoPedido $estado, array $items, string $cliente = 'Cliente de prueba'): Pedido
    {
        $pedido = Pedido::factory()->enEstado($estado)->conFechas(
            now()->subDay()->toDateString(),
            now()->addDay()->toDateString(),
        )->create([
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

    public function test_devuelve_parcialmente_en_buen_estado_sin_mover_stock_y_cierra_al_completar(): void
    {
        $producto = $this->producto(10);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 4]);
        $item = $pedido->items->firstOrFail();

        $servicio = app(DevolucionService::class);

        $parcial = $servicio->registrarDevolucion($pedido, [
            $item->id => ['devuelta' => 1],
        ], $this->deposito);

        $this->assertSame(EstadoPedido::EnEvento, $parcial->estado);
        $this->assertSame(1, $item->refresh()->cantidad_devuelta);
        $this->assertSame(0, $item->cantidad_danada);
        $this->assertSame(0, $item->cantidad_faltante);
        $this->assertSame(3, $item->pendienteDeDevolucion());
        $this->assertSame(3, $parcial->pendienteDeDevolucion());
        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
        $this->assertSame(0, Incidencia::count());
        $this->assertSame(0, TrasladoDirecto::count());

        $total = $servicio->registrarDevolucion($parcial, [
            $item->id => ['devuelta' => 3],
        ], $this->deposito);

        $this->assertSame(EstadoPedido::Cerrado, $total->estado);
        $this->assertSame(4, $item->refresh()->cantidad_devuelta);
        $this->assertSame(0, $total->pendienteDeDevolucion());
        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->count());
        $this->assertSame(0, Incidencia::count());
    }

    public function test_no_cierra_el_pedido_hasta_devolver_todas_las_unidades(): void
    {
        $productoA = $this->producto(5, nombre: 'Equipo A');
        $productoB = $this->producto(5, nombre: 'Equipo B');
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$productoA->id => 2, $productoB->id => 1]);
        $itemA = $pedido->items->firstWhere('producto_id', $productoA->id);
        $itemB = $pedido->items->firstWhere('producto_id', $productoB->id);

        $servicio = app(DevolucionService::class);

        $parcial = $servicio->registrarDevolucion($pedido, [
            $itemA->id => ['devuelta' => 2],
        ], $this->admin);

        $this->assertSame(EstadoPedido::EnEvento, $parcial->estado);
        $this->assertSame(1, $parcial->pendienteDeDevolucion());

        $final = $servicio->registrarDevolucion($parcial, [
            $itemB->id => ['devuelta' => 1],
        ], $this->admin);

        $this->assertSame(EstadoPedido::Cerrado, $final->estado);
        $this->assertSame(0, $final->pendienteDeDevolucion());
        $this->assertSame(2, $itemA->refresh()->cantidad_devuelta);
        $this->assertSame(1, $itemB->refresh()->cantidad_devuelta);
    }

    public function test_danado_y_faltante_generan_incidencias_movimiento_y_ajustan_stock(): void
    {
        $producto = $this->producto(10, 1, 1); // C = 8
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 4]);
        $item = $pedido->items->firstOrFail();

        $resultado = app(DevolucionService::class)->registrarDevolucion($pedido, [
            $item->id => ['devuelta' => 2, 'danada' => 1, 'faltante' => 1, 'notas' => 'Golpe en la carcasa'],
        ], $this->admin);

        $item->refresh();
        $producto->refresh();

        $this->assertSame(EstadoPedido::Cerrado, $resultado->estado);
        $this->assertSame(2, $item->cantidad_devuelta);
        $this->assertSame(1, $item->cantidad_danada);
        $this->assertSame(1, $item->cantidad_faltante);
        $this->assertSame(0, $item->pendienteDeDevolucion());

        // T = 10 - 1 faltante = 9; Q = 1 + 1 dañada = 2; F = 1.
        $this->assertSame(9, $producto->stock_total);
        $this->assertSame(2, $producto->en_reparacion);
        $this->assertSame(1, $producto->fuera_servicio);

        $this->assertSame(2, Incidencia::count());

        $danada = Incidencia::where('tipo', TipoIncidencia::Danado)->firstOrFail();
        $this->assertSame(1, $danada->cantidad);
        $this->assertSame(EstadoIncidencia::Pendiente, $danada->estado);
        $this->assertSame('Golpe en la carcasa', $danada->notas);
        $this->assertSame($pedido->id, $danada->pedido_id);
        $this->assertSame($item->id, $danada->pedido_item_id);
        $this->assertSame($producto->id, $danada->producto_id);
        $this->assertSame($this->admin->id, $danada->user_id);

        $faltante = Incidencia::where('tipo', TipoIncidencia::Faltante)->firstOrFail();
        $this->assertSame(1, $faltante->cantidad);
        $this->assertSame(EstadoIncidencia::Pendiente, $faltante->estado);
        $this->assertSame('Golpe en la carcasa', $faltante->notas);

        $this->assertSame(1, $producto->movimientos()->count());
        $movimiento = $producto->movimientos()->firstOrFail();
        $this->assertSame(TipoMovimiento::Incidencia, $movimiento->tipo);
        $this->assertSame(10, $movimiento->stock_total_anterior);
        $this->assertSame(9, $movimiento->stock_total_nuevo);
        $this->assertSame(1, $movimiento->en_reparacion_anterior);
        $this->assertSame(2, $movimiento->en_reparacion_nuevo);
        $this->assertSame(1, $movimiento->fuera_servicio_anterior);
        $this->assertSame(1, $movimiento->fuera_servicio_nuevo);
        $this->assertSame($this->admin->id, $movimiento->user_id);
        $this->assertStringContainsString('Devolución de '.$pedido->codigo, $movimiento->motivo);
        $this->assertStringContainsString('1 dañada (a reparación)', $movimiento->motivo);
        $this->assertStringContainsString('1 faltante (descontada del stock)', $movimiento->motivo);
    }

    public function test_el_pedido_puede_cerrarse_con_incidencias_pendientes(): void
    {
        $producto = $this->producto(10, 2, 0);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 3]);
        $item = $pedido->items->firstOrFail();

        $cerrado = app(DevolucionService::class)->registrarDevolucion($pedido, [
            $item->id => ['faltante' => 3],
        ], $this->deposito);

        $this->assertSame(EstadoPedido::Cerrado, $cerrado->estado);
        $this->assertSame(0, $cerrado->pendienteDeDevolucion());
        $this->assertTrue($cerrado->tieneIncidenciasPendientes());
        $this->assertSame(7, $producto->refresh()->stock_total);
        $this->assertSame(2, $producto->en_reparacion);
        $this->assertSame(1, Incidencia::where('estado', EstadoIncidencia::Pendiente)->count());
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Incidencia)->count());
    }

    public function test_rechaza_danados_o_faltantes_si_el_stock_queda_inconsistente(): void
    {
        // T = 3, Q = 2, F = 1: ya no queda stock disponible (C = 0).
        $producto = $this->producto(3, 2, 1);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 1]);
        $item = $pedido->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        foreach ([['faltante' => 1], ['danada' => 1]] as $linea) {
            try {
                $servicio->registrarDevolucion($pedido, [$item->id => $linea], $this->admin);
                $this->fail('Se esperaba una ValidationException por stock insuficiente.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('lineas.'.$item->id, $e->errors());
                $this->assertStringContainsString('No hay stock suficiente', $e->errors()['lineas.'.$item->id][0]);
                $this->assertStringContainsString($producto->nombre, $e->errors()['lineas.'.$item->id][0]);
            }
        }

        $this->assertSame(EstadoPedido::EnEvento, $pedido->refresh()->estado);
        $this->assertSame(0, $item->refresh()->cantidad_faltante);
        $this->assertSame(0, $item->cantidad_danada);
        $this->assertSame(0, $item->cantidad_devuelta);
        $this->assertSame(3, $producto->refresh()->stock_total);
        $this->assertSame(2, $producto->en_reparacion);
        $this->assertSame(1, $producto->fuera_servicio);
        $this->assertSame(0, Incidencia::where('pedido_id', $pedido->id)->count());
        $this->assertSame(0, $producto->movimientos()->count());
    }

    public function test_rechaza_cantidades_invalidas_sobrantes_y_pedidos_que_no_estan_en_evento(): void
    {
        $producto = $this->producto(10);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 2]);
        $item = $pedido->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        try {
            $servicio->registrarDevolucion($pedido, [$item->id => ['devuelta' => -1]], $this->admin);
            $this->fail('Se esperaba error por cantidad negativa.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("lineas.{$item->id}.devuelta", $e->errors());
        }

        try {
            $servicio->registrarDevolucion($pedido, [$item->id => ['danada' => 'abc']], $this->admin);
            $this->fail('Se esperaba error por cantidad no numérica.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("lineas.{$item->id}.danada", $e->errors());
        }

        try {
            $servicio->registrarDevolucion($pedido, [$item->id => ['devuelta' => 0, 'danada' => 0, 'faltante' => 0]], $this->admin);
            $this->fail('Se esperaba error cuando no se informan unidades.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lineas', $e->errors());
            $this->assertStringContainsString('al menos una unidad', $e->errors()['lineas'][0]);
        }

        try {
            $servicio->registrarDevolucion($pedido, [$item->id => ['devuelta' => 2, 'danada' => 1]], $this->admin);
            $this->fail('Se esperaba error por superar las unidades pendientes.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lineas.'.$item->id, $e->errors());
            $this->assertStringContainsString('superan las pendientes de devolución (2)', $e->errors()['lineas.'.$item->id][0]);
        }

        try {
            $servicio->registrarDevolucion($pedido, [999999 => ['devuelta' => 1]], $this->admin);
            $this->fail('Se esperaba error por un equipo ajeno al pedido.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lineas', $e->errors());
            $this->assertStringContainsString('no pertenece al pedido', $e->errors()['lineas'][0]);
        }

        try {
            $servicio->registrarDevolucion($pedido, [
                $item->id => ['danada' => 1, 'notas' => str_repeat('a', 501)],
            ], $this->admin);
            $this->fail('Se esperaba error por notas demasiado largas.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("lineas.{$item->id}.notas", $e->errors());
        }

        // Nada de lo anterior modificó el pedido ni el stock.
        $this->assertSame(EstadoPedido::EnEvento, $pedido->refresh()->estado);
        $this->assertSame(0, $item->refresh()->cantidad_devuelta);
        $this->assertSame(0, $item->cantidad_danada);
        $this->assertSame(0, $item->cantidad_faltante);
        $this->assertSame(2, $item->pendienteDeDevolucion());
        $this->assertSame(10, $producto->refresh()->stock_total);

        $pedido->update(['estado' => EstadoPedido::Cerrado]);

        try {
            $servicio->registrarDevolucion($pedido->refresh(), [$item->id => ['devuelta' => 1]], $this->admin);
            $this->fail('Se esperaba error por pedido fuera de evento.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
            $this->assertStringContainsString('pedidos en evento', $e->errors()['estado'][0]);
        }
    }

    public function test_resolver_danado_con_reingreso_lo_saca_de_reparacion(): void
    {
        $producto = $this->producto(10, 1, 0);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 3]);
        $item = $pedido->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        $servicio->registrarDevolucion($pedido, [
            $item->id => ['devuelta' => 1, 'danada' => 2],
        ], $this->admin);

        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(3, $producto->en_reparacion);

        $incidencia = Incidencia::where('tipo', TipoIncidencia::Danado)->firstOrFail();

        $resuelta = $servicio->resolverIncidencia($incidencia, EstadoIncidencia::Reingreso, 'Reparado en taller', $this->admin);

        $producto->refresh();

        $this->assertSame(EstadoIncidencia::Reingreso, $resuelta->estado);
        $this->assertSame('Reparado en taller', $resuelta->resolucion_notas);
        $this->assertSame($this->admin->id, $resuelta->resuelto_por);
        $this->assertNotNull($resuelta->resuelta_en);

        $this->assertSame(10, $producto->stock_total);
        $this->assertSame(1, $producto->en_reparacion);
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());

        $movimiento = $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->firstOrFail();
        $this->assertSame(10, $movimiento->stock_total_anterior);
        $this->assertSame(10, $movimiento->stock_total_nuevo);
        $this->assertSame(3, $movimiento->en_reparacion_anterior);
        $this->assertSame(1, $movimiento->en_reparacion_nuevo);
        $this->assertSame($this->admin->id, $movimiento->user_id);
        $this->assertStringContainsString($incidencia->codigo(), $movimiento->motivo);
        $this->assertStringContainsString('reingreso a stock', $movimiento->motivo);
    }

    public function test_resolver_danado_con_baja_descuenta_del_total_y_de_reparacion(): void
    {
        $producto = $this->producto(10, 1, 0);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 3]);
        $item = $pedido->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        $servicio->registrarDevolucion($pedido, [
            $item->id => ['devuelta' => 1, 'danada' => 2],
        ], $this->admin);

        $incidencia = Incidencia::where('tipo', TipoIncidencia::Danado)->firstOrFail();

        $resuelta = $servicio->resolverIncidencia($incidencia, 'baja', 'Daño irreversible', $this->admin);

        $producto->refresh();

        $this->assertSame(EstadoIncidencia::Baja, $resuelta->estado);
        $this->assertSame(8, $producto->stock_total);
        $this->assertSame(1, $producto->en_reparacion);
        $this->assertSame(0, $producto->fuera_servicio);

        $movimiento = $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->firstOrFail();
        $this->assertSame(10, $movimiento->stock_total_anterior);
        $this->assertSame(8, $movimiento->stock_total_nuevo);
        $this->assertSame(3, $movimiento->en_reparacion_anterior);
        $this->assertSame(1, $movimiento->en_reparacion_nuevo);
        $this->assertStringContainsString('baja definitiva', $movimiento->motivo);
    }

    public function test_resolver_faltante_con_reingreso_suma_al_stock_y_con_baja_no_genera_movimiento(): void
    {
        $producto = $this->producto(10, 0, 0);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 4]);
        $item = $pedido->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        // Primer faltante: aparece y reingresa a stock.
        $servicio->registrarDevolucion($pedido, [
            $item->id => ['devuelta' => 2, 'faltante' => 2],
        ], $this->admin);

        $this->assertSame(8, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->en_reparacion);

        $primera = Incidencia::where('tipo', TipoIncidencia::Faltante)->firstOrFail();
        $resuelta = $servicio->resolverIncidencia($primera, EstadoIncidencia::Reingreso, 'Apareció en el depósito', $this->admin);

        $producto->refresh();

        $this->assertSame(EstadoIncidencia::Reingreso, $resuelta->estado);
        $this->assertSame(10, $producto->stock_total);
        $this->assertSame(0, $producto->en_reparacion);
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());

        $movimiento = $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->firstOrFail();
        $this->assertSame(8, $movimiento->stock_total_anterior);
        $this->assertSame(10, $movimiento->stock_total_nuevo);
        $this->assertSame(0, $movimiento->en_reparacion_anterior);
        $this->assertSame(0, $movimiento->en_reparacion_nuevo);
        $this->assertStringContainsString('reingreso a stock', $movimiento->motivo);

        // Segundo faltante: se confirma la pérdida (baja) sin mover stock ni generar movimiento.
        $segundoPedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 2]);
        $segundoItem = $segundoPedido->items->firstOrFail();
        $servicio->registrarDevolucion($segundoPedido, [
            $segundoItem->id => ['faltante' => 2],
        ], $this->deposito);

        $this->assertSame(8, $producto->refresh()->stock_total);

        $segunda = Incidencia::where('tipo', TipoIncidencia::Faltante)
            ->where('id', '!=', $primera->id)
            ->firstOrFail();

        $resueltaBaja = $servicio->resolverIncidencia($segunda, EstadoIncidencia::Baja, 'Se confirma la pérdida', $this->deposito);

        $producto->refresh();

        $this->assertSame(EstadoIncidencia::Baja, $resueltaBaja->estado);
        $this->assertSame(8, $producto->stock_total);
        $this->assertSame(0, $producto->en_reparacion);
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());
    }

    public function test_resolver_valida_estado_resolucion_notas_y_reparacion_disponible(): void
    {
        $producto = $this->producto(10, 1, 0);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 1]);
        $item = $pedido->items->firstOrFail();
        $servicio = app(DevolucionService::class);

        $servicio->registrarDevolucion($pedido, [
            $item->id => ['danada' => 1],
        ], $this->admin);

        $producto->refresh();
        $this->assertSame(2, $producto->en_reparacion);

        $incidencia = Incidencia::where('tipo', TipoIncidencia::Danado)->firstOrFail();

        try {
            $servicio->resolverIncidencia($incidencia, 'pendiente', null, $this->admin);
            $this->fail('Se esperaba error por resolución inválida.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('resolucion', $e->errors());
        }

        try {
            $servicio->resolverIncidencia($incidencia, EstadoIncidencia::Reingreso, str_repeat('a', 501), $this->admin);
            $this->fail('Se esperaba error por notas de resolución demasiado largas.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('resolucionNotas', $e->errors());
        }

        // Simula un ajuste manual que dejó menos unidades en reparación que las informadas.
        $producto->update(['en_reparacion' => 0]);

        try {
            $servicio->resolverIncidencia($incidencia, EstadoIncidencia::Baja, null, $this->admin);
            $this->fail('Se esperaba error por falta de unidades en reparación.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stock', $e->errors());
            $this->assertStringContainsString('en reparación', $e->errors()['stock'][0]);
        }

        $this->assertSame(EstadoIncidencia::Pendiente, $incidencia->refresh()->estado);
        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());

        $producto->update(['en_reparacion' => 2]);
        $resuelta = $servicio->resolverIncidencia($incidencia, EstadoIncidencia::Reingreso, null, $this->admin);
        $this->assertSame(EstadoIncidencia::Reingreso, $resuelta->estado);

        try {
            $servicio->resolverIncidencia($incidencia, EstadoIncidencia::Reingreso, null, $this->admin);
            $this->fail('Se esperaba error al resolver una incidencia ya resuelta.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
            $this->assertStringContainsString('ya fue resuelta', $e->errors()['estado'][0]);
        }
    }

    public function test_la_devolucion_bloquea_productos_y_pedido_con_for_update_ordenado(): void
    {
        $producto = $this->producto(10);
        $pedido = $this->pedido(EstadoPedido::EnEvento, [$producto->id => 2]);
        $item = $pedido->items->firstOrFail();

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(DevolucionService::class)->registrarDevolucion($pedido, [
            $item->id => ['devuelta' => 1],
        ], $this->admin);

        $consultas = collect(DB::getQueryLog())->pluck('query')->map(fn ($sql) => strtolower($sql))->all();
        DB::disableQueryLog();

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => str_contains($sql, 'productos')
                    && str_contains($sql, 'for update')
                    && str_contains($sql, 'order by'),
            ),
            'La devolución debe bloquear los productos afectados ordenados por ID.',
        );

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => str_contains($sql, 'pedido_items')
                    && str_contains($sql, 'for update')
                    && str_contains($sql, 'order by'),
            ),
            'La devolución debe bloquear los items del pedido ordenados por ID.',
        );

        $this->assertTrue(
            collect($consultas)->contains(
                fn (string $sql): bool => (bool) preg_match('/from\s+[`"]?pedidos[`"]?\s+where/', $sql)
                    && str_contains($sql, 'for update'),
            ),
            'La devolución debe bloquear la fila del pedido.',
        );
    }
}
