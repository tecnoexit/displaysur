<?php

namespace Tests\Feature;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use App\Enums\TipoIncidencia;
use App\Enums\TipoMovimiento;
use App\Models\Incidencia;
use App\Models\Movimiento;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TrasladoDirecto;
use App\Models\User;
use Database\Seeders\DevolucionesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevolucionesDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function pedido(int $numero): Pedido
    {
        return Pedido::where('codigo', 'PED-'.now()->year.'-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT))
            ->firstOrFail();
    }

    public function test_el_seedero_deja_la_devolucion_parcial_el_traslado_y_las_incidencias_demo(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
        $origen = $this->pedido(4);
        $destino = $this->pedido(2);

        $this->assertSame(EstadoPedido::EnEvento, $origen->estado);
        $this->assertSame(EstadoPedido::Preparado, $destino->estado);

        // Devolución parcial de Andes Eventos: solo queda pendiente el cable XLR.
        $this->assertSame(4, $origen->pendienteDeDevolucion());
        $this->assertSame(3, $origen->unidadesDevueltas());
        $this->assertSame(1, $origen->unidadesDanadas());
        $this->assertSame(1, $origen->unidadesFaltantes());
        $this->assertSame(1, $origen->unidadesTransferidas());
        $this->assertSame(0, $origen->unidadesTrasladadas());
        $this->assertTrue($origen->tieneIncidenciasPendientes());

        $mic = $origen->items()->whereHas('producto', fn ($q) => $q->where('codigo', 'MIC-DINAMICO'))->firstOrFail();
        $this->assertSame(4, $mic->cantidad);
        $this->assertSame(2, $mic->cantidad_devuelta);
        $this->assertSame(1, $mic->cantidad_danada);
        $this->assertSame(0, $mic->cantidad_faltante);
        $this->assertSame(1, $mic->cantidad_transferida);
        $this->assertSame(0, $mic->pendienteDeDevolucion());

        $tra = $origen->items()->whereHas('producto', fn ($q) => $q->where('codigo', 'TRA-TX'))->firstOrFail();
        $this->assertSame(1, $tra->cantidad_devuelta);
        $this->assertSame(1, $tra->cantidad_faltante);
        $this->assertSame(0, $tra->cantidad_danada);
        $this->assertSame(0, $tra->pendienteDeDevolucion());

        $cab = $origen->items()->whereHas('producto', fn ($q) => $q->where('codigo', 'CAB-XLR10'))->firstOrFail();
        $this->assertSame(4, $cab->pendienteDeDevolucion());
        $this->assertSame(0, $cab->cantidad_devuelta);
        $this->assertSame(0, $cab->cantidad_danada);
        $this->assertSame(0, $cab->cantidad_faltante);
        $this->assertSame(0, $cab->cantidad_transferida);

        // El pedido destino (Teatro Municipal) recibió el micrófono que faltaba cubrir.
        $itemDestino = $destino->items()->where('producto_id', $mic->producto_id)->firstOrFail();
        $this->assertSame(1, $itemDestino->cantidad);
        $this->assertSame(1, $itemDestino->cantidad_trasladada);
        $this->assertSame(0, $itemDestino->necesidadDesdeDeposito());
        $this->assertSame(1, $destino->unidadesTrasladadas());

        // Traslado directo del mismo día (la devolución del origen es la salida del destino).
        $this->assertSame(1, TrasladoDirecto::count());
        $traslado = TrasladoDirecto::firstOrFail();
        $this->assertSame($origen->id, $traslado->pedido_origen_id);
        $this->assertSame($destino->id, $traslado->pedido_destino_id);
        $this->assertSame($mic->id, $traslado->pedido_item_origen_id);
        $this->assertSame($itemDestino->id, $traslado->pedido_item_destino_id);
        $this->assertSame($mic->producto_id, $traslado->producto_id);
        $this->assertSame(1, $traslado->cantidad);
        $this->assertTrue($traslado->mismo_dia);
        $this->assertSame(now()->toDateString(), $traslado->fecha->toDateString());
        $this->assertSame($admin->id, $traslado->user_id);
        $this->assertNotNull($traslado->notas);
        $this->assertSame($origen->fecha_devolucion->toDateString(), $destino->fecha_salida->toDateString());

        // Incidencias: dañado pendiente del micrófono y faltante resuelto del transmisor.
        $this->assertSame(2, Incidencia::count());

        $danada = Incidencia::where('tipo', TipoIncidencia::Danado)->firstOrFail();
        $this->assertSame($origen->id, $danada->pedido_id);
        $this->assertSame($mic->id, $danada->pedido_item_id);
        $this->assertSame(1, $danada->cantidad);
        $this->assertSame(EstadoIncidencia::Pendiente, $danada->estado);
        $this->assertSame($admin->id, $danada->user_id);
        $this->assertNull($danada->resuelta_en);

        $faltante = Incidencia::where('tipo', TipoIncidencia::Faltante)->firstOrFail();
        $this->assertSame($origen->id, $faltante->pedido_id);
        $this->assertSame($tra->id, $faltante->pedido_item_id);
        $this->assertSame(1, $faltante->cantidad);
        $this->assertSame(EstadoIncidencia::Reingreso, $faltante->estado);
        $this->assertSame($admin->id, $faltante->resuelto_por);
        $this->assertNotNull($faltante->resuelta_en);
        $this->assertNotNull($faltante->resolucion_notas);

        // Stock resultante: el micrófono suma 1 en reparación; el transmisor vuelve a su total.
        $productoMic = Producto::where('codigo', 'MIC-DINAMICO')->firstOrFail();
        $this->assertSame(10, $productoMic->stock_total);
        $this->assertSame(1, $productoMic->en_reparacion);
        $this->assertSame(0, $productoMic->fuera_servicio);

        $productoTra = Producto::where('codigo', 'TRA-TX')->firstOrFail();
        $this->assertSame(6, $productoTra->stock_total);
        $this->assertSame(0, $productoTra->en_reparacion);

        $productoCab = Producto::where('codigo', 'CAB-XLR10')->firstOrFail();
        $this->assertSame(36, $productoCab->stock_total);
        $this->assertSame(0, $productoCab->en_reparacion);
        $this->assertSame(2, $productoCab->fuera_servicio);

        // Movimientos: incidencia del micrófono, incidencia y resolución del transmisor.
        $this->assertSame(1, $productoMic->movimientos()->where('tipo', TipoMovimiento::Incidencia)->count());
        $movMic = $productoMic->movimientos()->where('tipo', TipoMovimiento::Incidencia)->firstOrFail();
        $this->assertSame(10, $movMic->stock_total_anterior);
        $this->assertSame(10, $movMic->stock_total_nuevo);
        $this->assertSame(0, $movMic->en_reparacion_anterior);
        $this->assertSame(1, $movMic->en_reparacion_nuevo);

        $this->assertSame(1, $productoTra->movimientos()->where('tipo', TipoMovimiento::Incidencia)->count());
        $this->assertSame(1, $productoTra->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());
        $resolucion = $productoTra->movimientos()->where('tipo', TipoMovimiento::Resolucion)->firstOrFail();
        $this->assertSame(5, $resolucion->stock_total_anterior);
        $this->assertSame(6, $resolucion->stock_total_nuevo);

        $this->assertSame(1, $productoCab->movimientos()->count());
        $this->assertSame(TipoMovimiento::Alta, $productoCab->movimientos()->firstOrFail()->tipo);
    }

    public function test_el_seedero_es_idempotente(): void
    {
        $movimientos = Movimiento::count();

        $this->seed(DevolucionesDemoSeeder::class);

        $this->assertSame(2, Incidencia::count());
        $this->assertSame(1, TrasladoDirecto::count());
        $this->assertSame($movimientos, Movimiento::count());
        $this->assertSame(4, $this->pedido(4)->pendienteDeDevolucion());
        $this->assertSame(4, $this->pedido(2)->items()->count());
    }
}
