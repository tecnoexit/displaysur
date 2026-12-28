<?php

namespace Tests\Feature;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use App\Enums\TipoIncidencia;
use App\Enums\TipoMovimiento;
use App\Livewire\GestionDevoluciones;
use App\Models\Incidencia;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\TrasladoDirecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GestionDevolucionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
    }

    private function deposito(): User
    {
        return User::where('email', 'deposito@displaysur.com.ar')->firstOrFail();
    }

    private function producto(string $codigo): Producto
    {
        return Producto::where('codigo', $codigo)->firstOrFail();
    }

    private function pedido(int $numero): Pedido
    {
        return Pedido::where('codigo', 'PED-'.now()->year.'-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT))
            ->firstOrFail();
    }

    private function itemDe(Pedido $pedido, string $codigoProducto): PedidoItem
    {
        return $pedido->items()
            ->where('producto_id', $this->producto($codigoProducto)->id)
            ->firstOrFail();
    }

    public function test_la_pantalla_requiere_autenticacion_y_esta_habilitada_para_ambos_roles(): void
    {
        $this->get(route('devoluciones.index'))->assertRedirect(route('login'));

        foreach ([$this->admin(), $this->deposito()] as $usuario) {
            $this->actingAs($usuario)
                ->get(route('devoluciones.index'))
                ->assertOk()
                ->assertSee('Devoluciones')
                ->assertSee('Recibí los equipos que vuelven de un evento')
                ->assertSee('Andes Eventos')
                ->assertSee('PED-'.now()->year.'-0004')
                ->assertSee('Incidencias')
                ->assertSee(route('devoluciones.index'))
                ->assertDontSee('Etapa 4');
        }

        $sinRol = User::factory()->create();

        $this->actingAs($sinRol)->get(route('devoluciones.index'))->assertForbidden();
        Livewire::test(GestionDevoluciones::class)->assertForbidden();
    }

    public function test_el_listado_muestra_estadisticas_filtros_y_solo_pedidos_en_evento_o_cerrados(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionDevoluciones::class)
            ->assertViewHas('pestana', 'devoluciones')
            ->assertViewHas('estadisticas', fn (array $e) => $e === [
                'en_evento' => 1,
                'pendientes' => 4,
                'cerrados' => 0,
                'incidencias_pendientes' => 1,
                'incidencias_resueltas' => 1,
                'traslados' => 1,
            ])
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1
                && $pedidos->first()->cliente === 'Andes Eventos')
            ->assertViewHas('hayFiltros', false)
            ->assertSee('Andes Eventos')
            ->assertSee('Lanzamiento de Producto')
            ->assertSee('4')
            ->assertSee('unidades pendientes')
            ->assertSee('Con incidencias pendientes')
            ->assertDontSee('Teatro Municipal')
            ->assertDontSee('Universidad Nacional')
            ->assertDontSee('Congreso Internacional de Tecnología')
            // Búsqueda por código, cliente, evento y lugar.
            ->set('busqueda', 'Andes')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertViewHas('hayFiltros', true)
            ->assertSee('Limpiar filtros')
            ->set('busqueda', 'Lanzamiento')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->set('busqueda', 'Aurora')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->set('busqueda', '0004')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->set('busqueda', 'Teatro')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 0)
            ->assertSee('No hay pedidos para mostrar')
            ->call('limpiarFiltros')
            ->assertSet('busqueda', '')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            // Filtro por estado.
            ->set('filtroEstado', EstadoPedido::Cerrado->value)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 0)
            ->set('filtroEstado', EstadoPedido::EnEvento->value)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertSee('Andes Eventos')
            ->call('limpiarFiltros')
            ->assertViewHas('hayFiltros', false);
    }

    public function test_el_listado_pagina_los_pedidos_cerrados(): void
    {
        for ($i = 0; $i < 9; $i++) {
            Pedido::factory()->enEstado(EstadoPedido::Cerrado)->conFechas(
                now()->subDays(6)->toDateString(),
                now()->subDays(4)->toDateString(),
            )->create();
        }

        $this->actingAs($this->admin());

        Livewire::test(GestionDevoluciones::class)
            ->assertViewHas('estadisticas', fn (array $e) => $e['cerrados'] === 9 && $e['en_evento'] === 1)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 10
                && $pedidos->count() === 8
                && $pedidos->currentPage() === 1)
            ->call('setPage', 2)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->count() === 2 && $pedidos->currentPage() === 2);

        // Al crear un pedido cerrado nuevo, la búsqueda reinicia la página.
        $this->actingAs($this->admin());

        Livewire::test(GestionDevoluciones::class)
            ->call('setPage', 2)
            ->set('busqueda', 'Andes')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->currentPage() === 1 && $pedidos->total() === 1);
    }

    public function test_registra_una_devolucion_parcial_y_cierra_el_pedido_al_completar(): void
    {
        $pedido = $this->pedido(4);
        $this->actingAs($this->deposito());

        $cab = $this->itemDe($pedido, 'CAB-XLR10'); // 4 pendientes; los otros equipos ya están saldados.
        $mic = $this->itemDe($pedido, 'MIC-DINAMICO');

        // No se puede abrir devolución de un pedido que no está en evento.
        Livewire::test(GestionDevoluciones::class)
            ->call('abrirDevolucion', $this->pedido(2)->id)
            ->assertSet('modalDevolucion', false)
            ->assertSee('Solo se pueden registrar devoluciones de pedidos en evento.');

        $componente = Livewire::test(GestionDevoluciones::class)
            ->call('abrirDevolucion', $pedido->id)
            ->assertSet('modalDevolucion', true)
            ->assertSet('pedidoDevolucionId', $pedido->id)
            ->assertSee('Registrar devolución')
            ->assertSee('Cable XLR 10 m')
            ->assertViewHas('pedidoDevolucion', fn ($p) => $p->id === $pedido->id);

        // Solo se listan los equipos con unidades pendientes.
        $lineas = $componente->get('lineas');
        $this->assertSame([$cab->id], array_keys($lineas));
        $this->assertSame('0', $lineas[$cab->id]['devuelta']);

        // Sin unidades informadas el servicio rechaza y el modal sigue abierto.
        $componente
            ->call('guardarDevolucion')
            ->assertHasErrors(['lineas'])
            ->assertSee('Registrá al menos una unidad devuelta, dañada o faltante.')
            ->assertSet('modalDevolucion', true)
            ->set("lineas.{$cab->id}.devuelta", '2')
            ->call('guardarDevolucion')
            ->assertHasNoErrors()
            ->assertSet('modalDevolucion', false)
            ->assertSet('pedidoDevolucionId', null)
            ->assertSee('Devolución parcial registrada correctamente.');

        $this->assertSame(EstadoPedido::EnEvento, $pedido->refresh()->estado);
        $this->assertSame(2, $cab->refresh()->cantidad_devuelta);
        $this->assertSame(2, $cab->pendienteDeDevolucion());
        $this->assertSame(2, $pedido->pendienteDeDevolucion());
        // El micrófono ya estaba saldado por la devolución demo y no se toca.
        $this->assertSame(2, $mic->refresh()->cantidad_devuelta);
        $this->assertSame(0, $mic->pendienteDeDevolucion());

        // Al reabrir solo se ofrecen las 2 unidades que quedan pendientes.
        $componente
            ->call('abrirDevolucion', $pedido->id)
            ->assertSet('modalDevolucion', true)
            ->call('devolverTodo')
            ->assertSet("lineas.{$cab->id}.devuelta", '2')
            ->assertSet("lineas.{$cab->id}.danada", '0')
            ->assertSet("lineas.{$cab->id}.faltante", '0')
            ->call('cerrarDevolucion')
            ->assertSet('modalDevolucion', false);

        // Devolución total desde el botón "devolver todo".
        $componente
            ->call('abrirDevolucion', $pedido->id)
            ->call('devolverTodo')
            ->call('guardarDevolucion')
            ->assertHasNoErrors()
            ->assertSet('modalDevolucion', false)
            ->assertSee('Devolución registrada: el pedido quedó cerrado.');

        $this->assertSame(EstadoPedido::Cerrado, $pedido->refresh()->estado);
        $this->assertSame(4, $cab->refresh()->cantidad_devuelta);
        $this->assertSame(0, $pedido->pendienteDeDevolucion());
        $this->assertSame(36, $this->producto('CAB-XLR10')->fresh()->stock_total);
    }

    public function test_registra_danado_y_faltante_desde_el_modal_con_validaciones(): void
    {
        $pedido = $this->pedido(4);
        $cab = $this->itemDe($pedido, 'CAB-XLR10');
        $producto = $this->producto('CAB-XLR10'); // 36 totales, 0 en reparación, 2 fuera de servicio.
        $this->actingAs($this->deposito());

        $componente = Livewire::test(GestionDevoluciones::class)
            ->call('abrirDevolucion', $pedido->id);

        // Cantidades no numéricas.
        $componente
            ->set("lineas.{$cab->id}.devuelta", 'dos')
            ->call('guardarDevolucion')
            ->assertHasErrors(["lineas.{$cab->id}.devuelta"])
            ->assertSet('modalDevolucion', true);

        // Más unidades que las pendientes: error del servicio mapeado a la línea.
        $componente
            ->set("lineas.{$cab->id}.devuelta", '3')
            ->set("lineas.{$cab->id}.danada", '2')
            ->call('guardarDevolucion')
            ->assertHasErrors(["lineas.{$cab->id}"])
            ->assertSee('superan las pendientes de devolución (4)')
            ->assertSet('modalDevolucion', true);

        $this->assertSame(0, $cab->refresh()->cantidad_devuelta);
        $this->assertSame(36, $producto->refresh()->stock_total);

        // Devolución válida: 1 en buen estado, 1 dañado y 1 faltante; queda 1 pendiente.
        $componente
            ->set("lineas.{$cab->id}.devuelta", '1')
            ->set("lineas.{$cab->id}.danada", '1')
            ->set("lineas.{$cab->id}.faltante", '1')
            ->set("lineas.{$cab->id}.notas", 'Cable cortado y conector roto')
            ->call('guardarDevolucion')
            ->assertHasNoErrors()
            ->assertSet('modalDevolucion', false)
            ->assertSee('Devolución parcial registrada correctamente.');

        $cab->refresh();
        $producto->refresh();

        $this->assertSame(EstadoPedido::EnEvento, $pedido->refresh()->estado);
        $this->assertSame(1, $cab->cantidad_devuelta);
        $this->assertSame(1, $cab->cantidad_danada);
        $this->assertSame(1, $cab->cantidad_faltante);
        $this->assertSame(1, $cab->pendienteDeDevolucion());

        $this->assertSame(35, $producto->stock_total);
        $this->assertSame(1, $producto->en_reparacion);
        $this->assertSame(2, $producto->fuera_servicio);
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Incidencia)->count());

        $incidencia = Incidencia::where('producto_id', $producto->id)
            ->where('tipo', TipoIncidencia::Danado)
            ->firstOrFail();
        $this->assertSame('Cable cortado y conector roto', $incidencia->notas);
        $this->assertSame(1, $incidencia->cantidad);
        $this->assertSame(1, Incidencia::where('producto_id', $producto->id)->where('tipo', TipoIncidencia::Faltante)->count());

        // La lista marca el pedido con incidencias pendientes y actualiza estadísticas.
        $componente
            ->assertViewHas('estadisticas', fn (array $e) => $e['pendientes'] === 1
                && $e['en_evento'] === 1
                && $e['incidencias_pendientes'] === 3
                && $e['incidencias_resueltas'] === 1);
    }

    public function test_el_modal_de_traslado_avisa_cuando_no_hay_destinos_para_el_equipo(): void
    {
        $pedido = $this->pedido(4);
        $tv = $this->producto('TV-55-4K');
        // La TV no está en ningún pedido confirmado o preparado que la necesite.
        $itemTv = $pedido->items()->create(['producto_id' => $tv->id, 'cantidad' => 1]);
        $cab = $this->itemDe($pedido, 'CAB-XLR10');
        $this->actingAs($this->admin());

        Livewire::test(GestionDevoluciones::class)
            ->call('abrirTraslado', $pedido->id)
            ->assertSet('modalTraslado', true)
            ->assertSet('itemOrigenId', (string) $cab->id)
            ->assertSet('trasladoDestinoId', '')
            ->assertViewHas('itemsOrigenTraslado', fn ($items) => $items->pluck('id')->all() === [$cab->id, $itemTv->id])
            ->assertViewHas('destinosTraslado', fn ($destinos) => $destinos->pluck('id')->all() === [$this->pedido(1)->id])
            ->set('itemOrigenId', (string) $itemTv->id)
            ->assertSet('trasladoDestinoId', '')
            ->assertViewHas('destinosTraslado', fn ($destinos) => $destinos->isEmpty())
            ->assertViewHas('itemOrigenSeleccionado', fn ($item) => $item?->id === $itemTv->id)
            ->assertSee('No hay pedidos confirmados o preparados que incluyan '.$tv->nombre.' y que todavía necesiten unidades desde el depósito.')
            ->call('guardarTraslado')
            ->assertHasErrors(['trasladoDestinoId']);
    }

    public function test_traslado_directo_mismo_dia_requiere_confirmacion_y_cierra_el_origen(): void
    {
        $origen = $this->pedido(4);        // en_evento, devuelve mañana.
        $centro = $this->pedido(1);        // confirmado, sale en 3 días: otro día.
        $teatro = $this->pedido(2);        // preparado, sale mañana: mismo día que la devolución del origen.
        $cab = $this->itemDe($origen, 'CAB-XLR10');
        $itemTeatro = $teatro->items()->create([
            'producto_id' => $cab->producto_id,
            'cantidad' => 2,
        ]);
        $this->actingAs($this->deposito());

        $componente = Livewire::test(GestionDevoluciones::class)
            ->call('abrirTraslado', $origen->id)
            ->assertSet('modalTraslado', true)
            ->assertSet('pedidoOrigenId', $origen->id)
            ->assertSet('itemOrigenId', (string) $cab->id)
            ->assertSet('confirmarMismoDia', false)
            ->assertSee('Traslado directo')
            ->assertViewHas('destinosTraslado', fn ($destinos) => $destinos->pluck('id')->all() === [$teatro->id, $centro->id]);

        // Validación de cantidad en el formulario.
        $componente
            ->set('trasladoDestinoId', (string) $centro->id)
            ->assertViewHas('mismoDiaTraslado', false)
            ->assertViewHas('necesidadDestino', 6)
            ->set('trasladoCantidad', '0')
            ->call('guardarTraslado')
            ->assertHasErrors(['trasladoCantidad'])
            ->assertSet('modalTraslado', true);

        // Primer traslado parcial a un pedido que sale otro día.
        $componente
            ->set('trasladoCantidad', '2')
            ->set('trasladoNotas', 'Sale del hotel al centro de convenciones')
            ->call('guardarTraslado')
            ->assertHasNoErrors()
            ->assertSet('modalTraslado', false)
            ->assertSee('Traslado directo registrado correctamente.');

        $this->assertSame(2, $cab->refresh()->cantidad_transferida);
        $this->assertSame(2, $cab->pendienteDeDevolucion());
        $this->assertSame(2, $this->itemDe($centro, 'CAB-XLR10')->cantidad_trasladada);
        $this->assertSame(4, $this->itemDe($centro, 'CAB-XLR10')->necesidadDesdeDeposito());
        $this->assertSame(2, TrasladoDirecto::count());

        $primero = TrasladoDirecto::orderByDesc('id')->firstOrFail();
        $this->assertFalse($primero->mismo_dia);
        $this->assertSame(2, $primero->cantidad);
        $this->assertSame($origen->id, $primero->pedido_origen_id);
        $this->assertSame($centro->id, $primero->pedido_destino_id);
        $this->assertSame('Sale del hotel al centro de convenciones', $primero->notas);
        $this->assertSame($this->deposito()->id, $primero->user_id);

        // Segundo traslado: el destino sale el mismo día de la devolución del origen.
        $componente
            ->call('abrirTraslado', $origen->id)
            ->assertSet('itemOrigenId', (string) $cab->id)
            ->set('trasladoDestinoId', (string) $teatro->id)
            ->assertViewHas('mismoDiaTraslado', true)
            ->assertViewHas('destinoSeleccionado', fn ($destino) => $destino?->id === $teatro->id)
            ->assertViewHas('necesidadDestino', 2)
            ->assertSee('Traslado el mismo día')
            ->assertSee('Confirmo el traslado directo el mismo día')
            ->set('trasladoCantidad', '1')
            ->set('trasladoNotas', 'Entrega directa en el Teatro Municipal')
            ->call('guardarTraslado')
            ->assertHasErrors(['confirmarMismoDia'])
            ->assertSee('Confirmá el traslado directo para continuar.')
            ->assertSet('modalTraslado', true);

        // Sin la confirmación no se registró nada.
        $this->assertSame(2, TrasladoDirecto::count());
        $this->assertSame(2, $cab->refresh()->cantidad_transferida);
        $this->assertSame(0, $itemTeatro->refresh()->cantidad_trasladada);

        // Cambiar de destino reinicia la confirmación.
        $componente
            ->set('confirmarMismoDia', true)
            ->set('trasladoDestinoId', (string) $centro->id)
            ->assertSet('confirmarMismoDia', false);

        // Con la confirmación explícita el traslado se registra.
        $componente
            ->set('trasladoDestinoId', (string) $teatro->id)
            ->set('confirmarMismoDia', true)
            ->call('guardarTraslado')
            ->assertHasNoErrors()
            ->assertSet('modalTraslado', false)
            ->assertSee('Traslado directo registrado correctamente.');

        $segundo = TrasladoDirecto::orderByDesc('id')->firstOrFail();
        $this->assertTrue($segundo->mismo_dia);
        $this->assertSame(1, $segundo->cantidad);
        $this->assertSame($origen->id, $segundo->pedido_origen_id);
        $this->assertSame($teatro->id, $segundo->pedido_destino_id);
        $this->assertSame($itemTeatro->id, $segundo->pedido_item_destino_id);
        $this->assertSame('Entrega directa en el Teatro Municipal', $segundo->notas);
        $this->assertSame(3, $cab->refresh()->cantidad_transferida);
        $this->assertSame(1, $cab->pendienteDeDevolucion());
        $this->assertSame(1, $itemTeatro->refresh()->cantidad_trasladada);
        $this->assertSame(1, $itemTeatro->necesidadDesdeDeposito());
        $this->assertSame(EstadoPedido::EnEvento, $origen->refresh()->estado);
        $this->assertSame('CAB-XLR10', $segundo->producto->codigo);

        // Último traslado: completa las 4 unidades del origen y lo cierra automáticamente.
        $componente
            ->call('abrirTraslado', $origen->id)
            ->assertSet('itemOrigenId', (string) $cab->id)
            ->set('trasladoDestinoId', (string) $centro->id)
            ->set('trasladoCantidad', '1')
            ->call('guardarTraslado')
            ->assertHasNoErrors()
            ->assertSet('modalTraslado', false)
            ->assertSee('Traslado directo registrado: el pedido origen quedó cerrado.');

        $this->assertSame(EstadoPedido::Cerrado, $origen->refresh()->estado);
        $this->assertSame(0, $origen->pendienteDeDevolucion());
        $this->assertSame(4, $cab->refresh()->cantidad_transferida);
        $this->assertSame(3, $this->itemDe($centro, 'CAB-XLR10')->cantidad_trasladada);
        // 3 traslados nuevos de CAB-XLR10 más el traslado demo del micrófono.
        $this->assertSame(3, TrasladoDirecto::where('pedido_origen_id', $origen->id)->where('producto_id', $cab->producto_id)->count());
        $this->assertSame(4, TrasladoDirecto::where('pedido_origen_id', $origen->id)->count());
        $this->assertSame(36, $this->producto('CAB-XLR10')->refresh()->stock_total);

        // El pedido cerrado sigue visible en el listado con filtro "Cerrados".
        $componente
            ->set('filtroEstado', EstadoPedido::Cerrado->value)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1
                && $pedidos->first()->id === $origen->id)
            ->assertViewHas('estadisticas', fn (array $e) => $e['en_evento'] === 0
                && $e['pendientes'] === 0
                && $e['cerrados'] === 1
                && $e['traslados'] === 4);
    }

    public function test_el_modal_de_detalle_muestra_contadores_traslados_e_incidencias(): void
    {
        $origen = $this->pedido(4);
        $teatro = $this->pedido(2);
        $incidenciaPendiente = Incidencia::where('estado', EstadoIncidencia::Pendiente->value)->firstOrFail();
        $this->actingAs($this->admin());

        Livewire::test(GestionDevoluciones::class)
            ->call('abrirDetalle', $origen->id)
            ->assertSet('detalleId', $origen->id)
            ->assertViewHas('detallePedido', fn ($p) => $p->id === $origen->id)
            ->assertSee('Andes Eventos')
            ->assertSee('Equipos y contadores')
            ->assertSee('Traslados directos')
            ->assertSee('Envió 1 unidad de Micrófono dinámico con pie')
            ->assertSee('Destino:')
            ->assertSee('PED-'.now()->year.'-0002')
            ->assertSee('Teatro Municipal')
            ->assertSee('Mismo día')
            ->assertSee('Se entrega directo en el Teatro Municipal al terminar el evento.')
            ->assertSee('Incidencias (2)')
            ->assertSee('Cápsula con golpe en la rejilla; queda en reparación.')
            ->assertSee('No volvió uno de los transmisores; se reclama al cliente.')
            ->assertSee('El cliente devolvió el transmisor al día siguiente; se reingresó a stock.')
            ->assertSee('Reingreso a stock')
            ->assertSee('Registrar devolución')
            ->assertSee('Traslado directo')
            ->call('cerrarDetalle')
            ->assertSet('detalleId', null)
            // El detalle del destino muestra el traslado recibido.
            ->call('abrirDetalle', $teatro->id)
            ->assertSee('Recibió 1 unidad de Micrófono dinámico con pie')
            ->assertSee('Origen:')
            ->assertSee('PED-'.now()->year.'-0004')
            ->assertSee('Se entrega directo en el Teatro Municipal al terminar el evento.')
            ->call('cerrarDetalle');
    }

    public function test_el_deposito_no_puede_resolver_incidencias_y_el_administrador_si(): void
    {
        $pendiente = Incidencia::where('estado', EstadoIncidencia::Pendiente->value)->firstOrFail();
        $this->assertSame(TipoIncidencia::Danado, $pendiente->tipo);
        $this->assertSame(1, $pendiente->cantidad);

        // Depósito: ve la pestaña y el listado de incidencias, pero no puede resolver.
        $this->actingAs($this->deposito());

        Livewire::test(GestionDevoluciones::class)
            ->assertSee('Incidencias')
            ->call('cambiarPestana', 'incidencias')
            ->assertSet('pestana', 'incidencias')
            ->assertViewHas('incidencias', fn ($incidencias) => $incidencias->total() === 2)
            ->assertSee('Dañados y faltantes')
            ->assertSee('Solo Administrador')
            ->assertDontSee('Resolver incidencia')
            ->call('abrirResolucion', $pendiente->id)
            ->assertForbidden();

        $this->assertSame(EstadoIncidencia::Pendiente, $pendiente->refresh()->estado);

        // Filtros de incidencias.
        $deposito = Livewire::test(GestionDevoluciones::class)
            ->call('cambiarPestana', 'incidencias')
            ->set('busquedaIncidencia', 'MIC-DINAMICO')
            ->assertViewHas('incidencias', fn ($incidencias) => $incidencias->total() === 1
                && $incidencias->first()->id === $pendiente->id)
            ->set('busquedaIncidencia', '')
            ->set('filtroTipoIncidencia', TipoIncidencia::Faltante->value)
            ->assertViewHas('incidencias', fn ($incidencias) => $incidencias->total() === 1
                && $incidencias->first()->tipo === TipoIncidencia::Faltante)
            ->set('filtroTipoIncidencia', '')
            ->set('filtroEstadoIncidencia', EstadoIncidencia::Pendiente->value)
            ->assertViewHas('incidencias', fn ($incidencias) => $incidencias->total() === 1
                && $incidencias->first()->id === $pendiente->id)
            ->set('filtroEstadoIncidencia', '')
            ->set('busquedaIncidencia', 'TRA-TX')
            ->assertViewHas('incidencias', fn ($incidencias) => $incidencias->total() === 1)
            ->set('busquedaIncidencia', 'Andes')
            ->assertViewHas('incidencias', fn ($incidencias) => $incidencias->total() === 2)
            ->call('limpiarFiltrosIncidencias')
            ->assertSet('busquedaIncidencia', '')
            ->assertSet('filtroTipoIncidencia', '')
            ->assertSet('filtroEstadoIncidencia', '')
            ->assertViewHas('hayFiltrosIncidencias', false);

        // Administrador: resuelve la incidencia pendiente con baja definitiva.
        $this->actingAs($this->admin());
        $producto = $this->producto('MIC-DINAMICO'); // 10 totales, 1 en reparación por el daño demo.

        $admin = Livewire::test(GestionDevoluciones::class)
            ->call('cambiarPestana', 'incidencias')
            ->assertSee('Resolver')
            ->assertDontSee('Solo Administrador')
            ->call('abrirResolucion', $pendiente->id)
            ->assertSet('incidenciaId', $pendiente->id)
            ->assertSee('Resolver incidencia')
            ->assertSee('Micrófono dinámico con pie')
            ->assertSee('La unidad se repara y vuelve al stock disponible. Sale de reparación.')
            ->assertSee('La unidad se descarta: baja del stock total y de reparación.')
            // Sin resolución elegida no avanza.
            ->call('guardarResolucion')
            ->assertHasErrors(['resolucion'])
            ->assertSet('incidenciaId', $pendiente->id)
            // Resolución válida.
            ->set('resolucion', EstadoIncidencia::Baja->value)
            ->set('resolucionNotas', 'Daño irreversible en la cápsula')
            ->call('guardarResolucion')
            ->assertHasNoErrors()
            ->assertSet('incidenciaId', null)
            ->assertSee('Incidencia resuelta: la unidad quedó dada de baja.')
            ->assertViewHas('estadisticas', fn (array $e) => $e['incidencias_pendientes'] === 0
                && $e['incidencias_resueltas'] === 2);

        $pendiente->refresh();
        $producto->refresh();

        $this->assertSame(EstadoIncidencia::Baja, $pendiente->estado);
        $this->assertSame('Daño irreversible en la cápsula', $pendiente->resolucion_notas);
        $this->assertSame($this->admin()->id, $pendiente->resuelto_por);
        $this->assertNotNull($pendiente->resuelta_en);
        $this->assertSame(9, $producto->stock_total);
        $this->assertSame(0, $producto->en_reparacion);
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());

        $admin
            ->assertSee('Baja definitiva')
            ->assertDontSee('Solo Administrador');

        // Una incidencia ya resuelta no se puede volver a abrir.
        $admin
            ->call('abrirResolucion', $pendiente->id)
            ->assertSee('La incidencia ya fue resuelta.')
            ->assertSet('incidenciaId', null);
    }

    public function test_resolver_una_incidencia_con_reingreso_desde_el_modal(): void
    {
        $pendiente = Incidencia::where('estado', EstadoIncidencia::Pendiente->value)->firstOrFail();
        $producto = $this->producto('MIC-DINAMICO');
        $this->actingAs($this->admin());

        Livewire::test(GestionDevoluciones::class)
            ->call('abrirResolucion', $pendiente->id)
            ->set('resolucion', EstadoIncidencia::Reingreso->value)
            ->call('guardarResolucion')
            ->assertHasNoErrors()
            ->assertSee('Incidencia resuelta: la unidad reingresó al stock.')
            ->assertViewHas('estadisticas', fn (array $e) => $e['incidencias_pendientes'] === 0
                && $e['incidencias_resueltas'] === 2);

        $this->assertSame(EstadoIncidencia::Reingreso, $pendiente->refresh()->estado);
        $this->assertSame(10, $producto->refresh()->stock_total);
        $this->assertSame(0, $producto->en_reparacion);
        $this->assertSame(1, $producto->movimientos()->where('tipo', TipoMovimiento::Resolucion)->count());
    }
}
