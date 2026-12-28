<?php

namespace Tests\Feature;

use App\Livewire\GestionPlanos;
use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GestionPlanosTest extends TestCase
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

    private function pedido(int $numero): Pedido
    {
        return Pedido::where('codigo', 'PED-'.now()->year.'-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT))
            ->firstOrFail();
    }

    public function test_la_pantalla_requiere_autenticacion_y_esta_habilitada_para_ambos_roles(): void
    {
        $this->get(route('planos.index'))->assertRedirect(route('login'));

        foreach ([$this->admin(), $this->deposito()] as $usuario) {
            $this->actingAs($usuario)
                ->get(route('planos.index'))
                ->assertOk()
                ->assertSee('Planos de eventos')
                ->assertSee('Planos por pedido')
                ->assertSee('Congreso Internacional de Tecnología')
                ->assertSee('Teatro Municipal')
                ->assertSee('Andes Eventos')
                ->assertSee(route('planos.index'))
                ->assertDontSee('Etapa 5');
        }

        $sinRol = User::factory()->create();

        $this->actingAs($sinRol)->get(route('planos.index'))->assertForbidden();
        Livewire::test(GestionPlanos::class)->assertForbidden();
    }

    public function test_el_deposito_ve_estadisticas_y_solo_puede_consultar_los_planos(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionPlanos::class)
            ->assertOk()
            ->assertViewHas('estadisticas', fn (array $e) => $e === [
                'total' => 4,
                'con_plano' => 1,
                'sin_plano' => 3,
                'elementos' => 22,
            ])
            ->assertViewHas('puedeEditar', false)
            ->assertViewHas('hayFiltros', false)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 4 && $pedidos->count() === 4)
            ->assertSee('Con plano')
            ->assertSee('Sin plano')
            ->assertSee('22')
            ->assertSee('Keynote de Innovación')
            ->assertSee('Gala de Primavera')
            ->assertSee('Ver plano')
            ->assertSee('Solo consulta')
            ->assertSee(route('pedidos.plano', $this->pedido(1)))
            ->assertDontSee('Crear plano')
            ->assertDontSee('Editar plano');
    }

    public function test_el_administrador_ve_crear_y_editar_plano(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionPlanos::class)
            ->assertOk()
            ->assertViewHas('puedeEditar', true)
            ->assertSee('Editar plano')
            ->assertSee('Crear plano')
            ->assertSee('22 elementos')
            ->assertSee(route('pedidos.plano', $this->pedido(1)))
            ->assertSee(route('pedidos.plano', $this->pedido(2)))
            ->assertDontSee('Ver plano')
            ->assertDontSee('Solo consulta');
    }

    public function test_la_busqueda_y_el_filtro_por_estado_del_plano_funcionan(): void
    {
        $this->actingAs($this->deposito());

        Livewire::test(GestionPlanos::class)
            // Búsqueda por cliente, evento, lugar y código.
            ->set('busqueda', 'Andes')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertViewHas('hayFiltros', true)
            ->assertSee('Andes Eventos')
            ->assertSee('Limpiar filtros')
            ->assertDontSee('Teatro Municipal')
            ->set('busqueda', 'Keynote')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertSee('Congreso Internacional de Tecnología')
            ->set('busqueda', 'Aurora')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertSee('Lanzamiento de Producto')
            ->set('busqueda', '0002')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertSee('Gala de Primavera')
            ->set('busqueda', 'inexistente')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 0)
            ->assertSee('No hay pedidos para mostrar')
            ->call('limpiarFiltros')
            ->assertSet('busqueda', '')
            ->assertSet('filtroPlano', 'todos')
            ->assertViewHas('hayFiltros', false)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 4)
            // Filtro por estado del plano.
            ->set('filtroPlano', 'con')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 1)
            ->assertViewHas('hayFiltros', true)
            ->assertSee('Congreso Internacional de Tecnología')
            ->assertDontSee('Teatro Municipal')
            ->set('filtroPlano', 'sin')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 3)
            ->assertSee('Teatro Municipal')
            ->assertSee('Jornadas de Ingeniería')
            ->assertDontSee('Congreso Internacional de Tecnología')
            // Combinación de búsqueda y filtro sin resultados (Keynote ya tiene plano).
            ->set('busqueda', 'Keynote')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 0)
            ->assertSee('No hay pedidos para mostrar')
            ->call('limpiarFiltros')
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 4);
    }

    public function test_la_paginacion_de_planos_funciona_de_a_ocho(): void
    {
        $this->actingAs($this->admin());

        Pedido::factory()->count(5)->create();

        Livewire::test(GestionPlanos::class)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 9 && $pedidos->count() === 8)
            ->call('setPage', 2)
            ->assertViewHas('pedidos', fn ($pedidos) => $pedidos->total() === 9 && $pedidos->count() === 1 && $pedidos->currentPage() === 2)
            ->assertViewHas('estadisticas', fn (array $e) => $e['total'] === 9
                && $e['con_plano'] === 1
                && $e['sin_plano'] === 8
                && $e['elementos'] === 22);
    }

    public function test_el_listado_muestra_el_ultimo_editor_y_el_total_de_elementos(): void
    {
        $admin = $this->admin();
        $this->actingAs($this->deposito());

        $plano = $this->pedido(1)->plano()->firstOrFail();
        $this->assertSame($admin->name, $plano->usuario->name);

        Livewire::test(GestionPlanos::class)
            ->assertSee('Con plano')
            ->assertSee('22 elementos')
            ->assertSee($admin->name)
            ->assertSee($plano->updated_at->format('d/m/Y H:i'))
            ->assertSee('Todavía no se armó.');
    }
}
