<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Livewire\EditorPlano;
use App\Livewire\GestionCategorias;
use App\Livewire\GestionPedidos;
use App\Livewire\GestionPlanos;
use App\Livewire\GestionProductos;
use App\Livewire\HistorialMovimientos;
use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\Producto;
use App\Models\User;
use App\Services\PlanoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DepositoPermisosTest extends TestCase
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

    public function test_los_invitados_son_redirigidos_al_login_en_las_pantallas_del_deposito(): void
    {
        foreach (['productos.index', 'categorias.index', 'movimientos.index', 'pedidos.index', 'planos.index'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('login'));
        }

        $this->get(route('pedidos.plano', Pedido::firstOrFail()))->assertRedirect(route('login'));
    }

    public function test_el_administrador_y_el_deposito_acceden_a_productos_categorias_movimientos_y_pedidos(): void
    {
        foreach ([$this->admin(), $this->deposito()] as $usuario) {
            foreach (['productos.index', 'categorias.index', 'movimientos.index', 'pedidos.index'] as $ruta) {
                $this->actingAs($usuario)->get(route($ruta))->assertOk();
            }
        }
    }

    public function test_un_usuario_sin_rol_no_puede_acceder_al_deposito(): void
    {
        $usuario = User::factory()->create();

        foreach (['productos.index', 'categorias.index', 'movimientos.index', 'pedidos.index'] as $ruta) {
            $this->actingAs($usuario)->get(route($ruta))->assertForbidden();
        }

        $this->actingAs($usuario);

        Livewire::test(GestionProductos::class)->assertForbidden();
        Livewire::test(GestionCategorias::class)->assertForbidden();
        Livewire::test(HistorialMovimientos::class)->assertForbidden();
        Livewire::test(GestionPedidos::class)->assertForbidden();
    }

    public function test_el_deposito_puede_gestionar_categorias_productos_stock_y_movimientos(): void
    {
        $deposito = $this->deposito();
        $categoria = Categoria::firstOrFail();
        $producto = Producto::firstOrFail();

        $this->assertTrue($deposito->can('viewAny', Categoria::class));
        $this->assertTrue($deposito->can('create', Categoria::class));
        $this->assertTrue($deposito->can('update', $categoria));
        $this->assertTrue($deposito->can('delete', $categoria));

        $this->assertTrue($deposito->can('viewAny', Producto::class));
        $this->assertTrue($deposito->can('create', Producto::class));
        $this->assertTrue($deposito->can('update', $producto));
        $this->assertTrue($deposito->can('delete', $producto));
        $this->assertTrue($deposito->can('ajustar', $producto));

        $this->assertTrue($deposito->can('viewAny', Movimiento::class));
        $this->assertTrue($deposito->can('view', $producto->movimientos()->firstOrFail()));
    }

    public function test_el_administrador_tiene_acceso_total_a_las_policies_del_deposito(): void
    {
        $admin = $this->admin();
        $categoria = Categoria::firstOrFail();
        $producto = Producto::firstOrFail();

        $this->assertTrue($admin->can('viewAny', Categoria::class));
        $this->assertTrue($admin->can('create', Categoria::class));
        $this->assertTrue($admin->can('update', $categoria));
        $this->assertTrue($admin->can('delete', $categoria));

        $this->assertTrue($admin->can('viewAny', Producto::class));
        $this->assertTrue($admin->can('create', Producto::class));
        $this->assertTrue($admin->can('update', $producto));
        $this->assertTrue($admin->can('delete', $producto));
        $this->assertTrue($admin->can('ajustar', $producto));

        $this->assertTrue($admin->can('viewAny', Movimiento::class));
    }

    public function test_un_usuario_solo_con_permiso_de_lectura_de_productos_no_puede_modificar_el_deposito(): void
    {
        $producto = Producto::firstOrFail();
        $soloLectura = User::factory()->create();
        $soloLectura->givePermissionTo('productos.ver');

        $this->assertTrue($soloLectura->can('viewAny', Producto::class));
        $this->assertFalse($soloLectura->can('create', Producto::class));
        $this->assertFalse($soloLectura->can('update', $producto));
        $this->assertFalse($soloLectura->can('delete', $producto));
        $this->assertFalse($soloLectura->can('ajustar', $producto));
        $this->assertFalse($soloLectura->can('viewAny', Categoria::class));
        $this->assertFalse($soloLectura->can('viewAny', Movimiento::class));

        $this->actingAs($soloLectura)->get(route('productos.index'))->assertOk();
        $this->actingAs($soloLectura)->get(route('categorias.index'))->assertForbidden();
        $this->actingAs($soloLectura)->get(route('movimientos.index'))->assertForbidden();

        $this->actingAs($soloLectura);

        Livewire::test(GestionProductos::class)
            ->assertOk()
            ->call('abrirCrear')
            ->assertForbidden();

        Livewire::test(GestionProductos::class)
            ->assertOk()
            ->call('abrirEditar', $producto->id)
            ->assertForbidden();

        Livewire::test(GestionProductos::class)
            ->assertOk()
            ->call('abrirAjuste', $producto->id)
            ->assertForbidden();

        Livewire::test(GestionProductos::class)
            ->assertOk()
            ->set('ajusteId', $producto->id)
            ->call('guardarAjuste')
            ->assertForbidden();

        Livewire::test(GestionProductos::class)
            ->assertOk()
            ->call('pedirEliminar', $producto->id)
            ->assertForbidden();

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock_total' => $producto->stock_total]);
    }

    public function test_el_deposito_ve_y_mueve_pedidos_pero_no_los_crea_edita_ni_cancela(): void
    {
        $deposito = $this->deposito();
        $admin = $this->admin();
        $borrador = Pedido::where('estado', EstadoPedido::Borrador)->firstOrFail();
        $confirmado = Pedido::where('estado', EstadoPedido::Confirmado)->firstOrFail();
        $preparado = Pedido::where('estado', EstadoPedido::Preparado)->firstOrFail();

        $this->assertTrue($deposito->can('viewAny', Pedido::class));
        $this->assertTrue($deposito->can('view', $borrador));
        $this->assertTrue($deposito->can('imprimir', $preparado));
        $this->assertTrue($deposito->can('preparar', $confirmado));
        $this->assertTrue($deposito->can('despachar', $preparado));

        $this->assertFalse($deposito->can('create', Pedido::class));
        $this->assertFalse($deposito->can('update', $borrador));
        $this->assertFalse($deposito->can('confirmar', $borrador));
        $this->assertFalse($deposito->can('cancelar', $borrador));

        $this->assertTrue($admin->can('create', Pedido::class));
        $this->assertTrue($admin->can('update', $borrador));
        $this->assertTrue($admin->can('confirmar', $borrador));
        $this->assertTrue($admin->can('cancelar', $borrador));
        $this->assertTrue($admin->can('imprimir', $preparado));
    }

    public function test_el_deposito_puede_consultar_planos_pero_no_crearlos_ni_editarlos(): void
    {
        $deposito = $this->deposito();
        $admin = $this->admin();
        $conPlano = Pedido::whereHas('plano')->firstOrFail();
        $sinPlano = Pedido::whereDoesntHave('plano')->firstOrFail();

        $this->assertTrue($deposito->can('viewAny', PlanoEvento::class));
        $this->assertTrue($deposito->can('view', $conPlano->plano));
        $this->assertFalse($deposito->can('create', PlanoEvento::class));
        $this->assertFalse($deposito->can('update', $conPlano->plano));

        $this->assertTrue($admin->can('viewAny', PlanoEvento::class));
        $this->assertTrue($admin->can('create', PlanoEvento::class));
        $this->assertTrue($admin->can('update', $conPlano->plano));

        $this->actingAs($deposito)->get(route('planos.index'))->assertOk();
        $this->actingAs($deposito)->get(route('pedidos.plano', $conPlano))->assertOk()->assertSee('Solo lectura');
        $this->actingAs($deposito)->get(route('pedidos.plano', $sinPlano))->assertOk()->assertSee('Este pedido todavía no tiene plano');

        Livewire::test(GestionPlanos::class)->assertOk();

        $json = json_encode(
            app(PlanoService::class)->contenidoInicial($sinPlano),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        Livewire::test(EditorPlano::class, ['pedido' => $sinPlano])
            ->assertOk()
            ->call('guardar', $json)
            ->assertForbidden();

        $this->assertNull($sinPlano->fresh()->plano);
        $this->assertSame(1, PlanoEvento::count());
    }

    public function test_un_usuario_sin_rol_no_puede_acceder_a_los_planos(): void
    {
        $usuario = User::factory()->create();
        $pedido = Pedido::firstOrFail();

        $this->actingAs($usuario)->get(route('planos.index'))->assertForbidden();
        $this->actingAs($usuario)->get(route('pedidos.plano', $pedido))->assertForbidden();

        $this->actingAs($usuario);

        Livewire::test(GestionPlanos::class)->assertForbidden();
        Livewire::test(EditorPlano::class, ['pedido' => $pedido])->assertForbidden();
    }
}
