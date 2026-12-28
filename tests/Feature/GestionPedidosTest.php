<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Livewire\GestionPedidos;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class GestionPedidosTest extends TestCase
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

    public function test_la_pantalla_de_pedidos_requiere_autenticacion_y_esta_habilitada_para_ambos_roles(): void
    {
        $this->get(route('pedidos.index'))->assertRedirect(route('login'));

        foreach ([$this->admin(), $this->deposito()] as $usuario) {
            $this->actingAs($usuario)
                ->get(route('pedidos.index'))
                ->assertOk()
                ->assertSee('Pedidos')
                ->assertSee('Listado de pedidos');
        }
    }

    public function test_el_listado_muestra_filtros_estadisticas_y_paginacion(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionPedidos::class)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 4)
            ->assertViewHas('estadisticas', fn (array $estadisticas) => $estadisticas['total'] === 4
                && $estadisticas['borrador'] === 1
                && $estadisticas['confirmado'] === 1
                && $estadisticas['preparado'] === 1
                && $estadisticas['en_evento'] === 1)
            ->assertSee('Congreso Internacional de Tecnología')
            ->assertSee('Hoja de armado')
            ->set('busqueda', 'Teatro Municipal')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertSee('Gala de Primavera')
            ->set('busqueda', '')
            ->set('filtroEstado', EstadoPedido::Preparado->value)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertSee('PED-'.now()->year.'-0002')
            ->call('limpiarFiltros')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 4);
    }

    public function test_el_filtro_de_fechas_y_la_paginacion_funcionan(): void
    {
        $this->actingAs($this->admin());

        for ($i = 0; $i < 9; $i++) {
            Pedido::factory()->conFechas('2027-04-10', '2027-04-12')->create();
        }

        Livewire::test(GestionPedidos::class)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->count() === 10 && $pedidos->total() === 13)
            ->call('setPage', 2)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->count() === 3 && $pedidos->currentPage() === 2)
            ->set('filtroDesde', '2027-04-01')
            ->set('filtroHasta', '2027-04-30')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 9);
    }

    public function test_el_administrador_puede_crear_un_pedido_con_disponibilidad_en_vivo(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto('TV-75-4K'); // 4 disponibles, 2 ya reservados por el demo -> quedan 2

        Livewire::test(GestionPedidos::class)
            ->assertSee('Nuevo pedido')
            ->call('abrirCrear')
            ->assertSet('modalAbierto', true)
            ->assertSee('Crear pedido')
            ->set('cliente', '  Cámara de Comercio  ')
            ->set('evento', 'Expo Comercial')
            ->set('lugar', 'Predio Ferial')
            ->set('contacto', 'Ana López · 11 4444-0000')
            ->set('fechaSalida', now()->addDays(3)->toDateString())
            ->set('fechaDevolucion', now()->addDays(5)->toDateString())
            ->set('items.1.productoId', (string) $producto->id)
            ->set('items.1.cantidad', '2')
            ->assertViewHas('disponibilidades', function (array $disponibilidades): bool {
                return ($disponibilidades[1]['disponible'] ?? null) === 2;
            })
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Pedido creado correctamente.');

        $pedido = Pedido::where('cliente', 'Cámara de Comercio')->firstOrFail();

        $this->assertSame(EstadoPedido::Borrador, $pedido->estado);
        $this->assertSame('Expo Comercial', $pedido->evento);
        $this->assertSame(2, $pedido->items()->first()->cantidad);
    }

    public function test_el_formulario_valida_cliente_fechas_cantidad_y_disponibilidad(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto('TV-75-4K');

        Livewire::test(GestionPedidos::class)
            ->call('abrirCrear')
            ->call('guardar')
            ->assertHasErrors(['cliente' => 'required', 'items.1.productoId' => 'required'])
            ->set('cliente', 'Empresa Ejemplo')
            ->set('fechaSalida', '2026-11-10')
            ->set('fechaDevolucion', '2026-11-09')
            ->call('guardar')
            ->assertHasErrors(['fechaDevolucion' => 'after'])
            ->set('fechaDevolucion', '2026-11-12')
            ->set('items.1.productoId', (string) $producto->id)
            ->set('items.1.cantidad', '0')
            ->call('guardar')
            ->assertHasErrors(['items.1.cantidad' => 'min'])
            ->set('items.1.cantidad', '9')
            ->call('guardar')
            ->assertHasErrors(['items.1.cantidad'])
            ->assertSee('No hay suficientes unidades disponibles');

        $this->assertDatabaseMissing('pedidos', ['cliente' => 'Empresa Ejemplo']);
    }

    public function test_el_administrador_puede_editar_confirmar_y_cancelar_un_pedido(): void
    {
        $this->actingAs($this->admin());
        $pedido = Pedido::where('estado', EstadoPedido::Borrador)->firstOrFail();

        Livewire::test(GestionPedidos::class)
            ->call('abrirEditar', $pedido->id)
            ->assertSet('modalAbierto', true)
            ->assertSet('cliente', $pedido->cliente)
            ->set('cliente', 'Universidad Nacional Actualizada')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('Pedido actualizado correctamente.');

        $this->assertSame('Universidad Nacional Actualizada', $pedido->fresh()->cliente);

        Livewire::test(GestionPedidos::class)
            ->call('pedirAccion', $pedido->id, 'confirmar')
            ->assertSet('accionTipo', 'confirmar')
            ->call('ejecutarAccion')
            ->assertSee('Pedido confirmado');

        $this->assertSame(EstadoPedido::Confirmado, $pedido->fresh()->estado);

        Livewire::test(GestionPedidos::class)
            ->call('pedirAccion', $pedido->id, 'cancelar')
            ->call('ejecutarAccion')
            ->assertSee('Pedido cancelado correctamente.');

        $this->assertSame(EstadoPedido::Cancelado, $pedido->fresh()->estado);
    }

    public function test_el_deposito_puede_preparar_y_despachar_pero_no_crear_ni_confirmar_ni_cancelar(): void
    {
        $this->actingAs($this->deposito());
        $confirmado = Pedido::where('estado', EstadoPedido::Confirmado)->firstOrFail();
        $preparado = Pedido::where('estado', EstadoPedido::Preparado)->firstOrFail();

        Livewire::test(GestionPedidos::class)
            ->assertDontSee('Nuevo pedido')
            ->call('abrirCrear')
            ->assertForbidden();

        Livewire::test(GestionPedidos::class)
            ->call('abrirEditar', $confirmado->id)
            ->assertForbidden();

        Livewire::test(GestionPedidos::class)
            ->call('pedirAccion', $confirmado->id, 'confirmar')
            ->assertForbidden();

        Livewire::test(GestionPedidos::class)
            ->call('pedirAccion', $confirmado->id, 'cancelar')
            ->assertForbidden();

        Livewire::test(GestionPedidos::class)
            ->call('preparar', $confirmado->id)
            ->assertSee('Pedido marcado como preparado.');

        $this->assertSame(EstadoPedido::Preparado, $confirmado->refresh()->estado);

        Livewire::test(GestionPedidos::class)
            ->call('despachar', $preparado->id)
            ->assertSee('Pedido despachado');

        $this->assertSame(EstadoPedido::EnEvento, $preparado->refresh()->estado);
    }

    public function test_el_modal_de_detalle_muestra_los_equipos_y_permite_imprimir_la_hoja(): void
    {
        $this->actingAs($this->deposito());
        $pedido = Pedido::where('estado', EstadoPedido::Preparado)->firstOrFail();

        Livewire::test(GestionPedidos::class)
            ->call('abrirDetalle', $pedido->id)
            ->assertSet('detalleId', $pedido->id)
            ->assertSee('Hoja de armado')
            ->assertSee('Micrófono inalámbrico de mano')
            ->assertDontSee('Editar pedido');

        $this->get(route('pedidos.hoja-de-armado', $pedido))->assertOk();
    }

    public function test_un_usuario_sin_permisos_de_pedidos_no_puede_entrar(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo('productos.ver');

        $this->actingAs($usuario)->get(route('pedidos.index'))->assertForbidden();

        $this->actingAs($usuario);
        Livewire::test(GestionPedidos::class)->assertForbidden();
    }
}
