<?php

namespace Tests\Feature;

use App\Livewire\EditorPlano;
use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\User;
use App\Services\PlanoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EditorPlanoTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    private function contenido(Pedido $pedido): array
    {
        return app(PlanoService::class)->contenidoInicial($pedido);
    }

    private function aJson(array $contenido): string
    {
        return json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function test_el_editor_requiere_autenticacion(): void
    {
        $this->get(route('pedidos.plano', $this->pedido(1)))->assertRedirect(route('login'));
    }

    public function test_un_usuario_sin_rol_no_puede_acceder_al_editor(): void
    {
        $sinRol = User::factory()->create();
        $pedido = $this->pedido(2);

        $this->actingAs($sinRol)->get(route('pedidos.plano', $pedido))->assertForbidden();
        Livewire::test(EditorPlano::class, ['pedido' => $pedido])->assertForbidden();
    }

    public function test_el_administrador_abre_un_pedido_sin_plano_y_ve_el_plano_nuevo(): void
    {
        $pedido = $this->pedido(2);

        $this->actingAs($this->admin())
            ->get(route('pedidos.plano', $pedido))
            ->assertOk()
            ->assertSee('Plano del evento')
            ->assertSee('Teatro Municipal')
            ->assertSee('Gala de Primavera')
            ->assertSee('Plano nuevo sin guardar')
            ->assertSee('Guardar plano')
            ->assertSee('Exportar PNG')
            ->assertSee('Imprimir')
            ->assertSee('Agregar elemento')
            ->assertSee('Escenario principal')
            ->assertSee('Elementos del plano')
            ->assertSee(route('planos.index'))
            ->assertDontSee('Solo lectura')
            ->assertDontSee('Este pedido todavía no tiene plano');
    }

    public function test_el_administrador_abre_un_pedido_con_plano_existente(): void
    {
        $admin = $this->admin();
        $pedido = $this->pedido(1);

        $this->actingAs($admin);

        Livewire::test(EditorPlano::class, ['pedido' => $pedido])
            ->assertOk()
            ->assertSet('existePlano', true)
            ->assertSet('puedeEditar', true)
            ->assertSet('totalElementos', 22)
            ->assertSee('Guardado ')
            ->assertSee('Pantalla LED principal')
            ->assertSee('Zona de acreditaciones')
            ->assertSee('Guardar plano')
            ->assertSee('Exportar PNG')
            ->assertSee('Imprimir')
            ->assertViewHas('config', function (array $config): bool {
                return $config['puedeEditar'] === true
                    && $config['existePlano'] === true
                    && $config['archivo'] === 'plano-PED-'.now()->year.'-0001.png'
                    && str_contains($config['titulo'], 'PED-'.now()->year.'-0001')
                    && str_contains($config['subtitulo'], 'Congreso Internacional de Tecnología')
                    && count($config['contenido']['elementos']) === 22;
            });
    }

    public function test_el_deposito_consulta_un_plano_existente_en_solo_lectura(): void
    {
        $deposito = $this->deposito();
        $pedido = $this->pedido(1);

        $this->actingAs($deposito);

        Livewire::test(EditorPlano::class, ['pedido' => $pedido])
            ->assertOk()
            ->assertSet('puedeEditar', false)
            ->assertSet('existePlano', true)
            ->assertSee('Solo lectura')
            ->assertSee('Guardado ')
            ->assertSee('Exportar PNG')
            ->assertSee('Imprimir')
            ->assertSee('Pantalla LED principal')
            ->assertDontSee('Guardar plano')
            ->assertDontSee('Agregar elemento')
            ->assertViewHas('config', function (array $config): bool {
                return $config['puedeEditar'] === false
                    && $config['existePlano'] === true
                    && count($config['contenido']['elementos']) === 22
                    && $config['mensajeGuardado'] !== '';
            });

        $this->get(route('pedidos.plano', $pedido))
            ->assertOk()
            ->assertSee('Solo lectura')
            ->assertSee('Exportar PNG')
            ->assertSee('Imprimir');
    }

    public function test_el_deposito_ve_un_estado_vacio_si_el_pedido_no_tiene_plano(): void
    {
        $deposito = $this->deposito();
        $pedido = $this->pedido(2);

        $this->actingAs($deposito);

        Livewire::test(EditorPlano::class, ['pedido' => $pedido])
            ->assertOk()
            ->assertSet('puedeEditar', false)
            ->assertSet('existePlano', false)
            ->assertSee('Solo lectura')
            ->assertSee('Este pedido todavía no tiene plano')
            ->assertSee('Volver a Planos')
            ->assertDontSee('Exportar PNG')
            ->assertDontSee('Guardar plano')
            ->assertDontSee('Agregar elemento')
            ->assertViewHas('config', function (array $config): bool {
                return $config['puedeEditar'] === false
                    && $config['existePlano'] === false
                    && $config['contenido'] === null
                    && $config['mensajeGuardado'] === 'Plano nuevo sin guardar';
            });
    }

    public function test_el_administrador_guarda_un_plano_nuevo(): void
    {
        $admin = $this->admin();
        $pedido = $this->pedido(2);
        $contenido = $this->contenido($pedido);

        $this->actingAs($admin);

        Livewire::test(EditorPlano::class, ['pedido' => $pedido])
            ->assertSet('existePlano', false)
            ->call('guardar', $this->aJson($contenido))
            ->assertHasNoErrors()
            ->assertSet('existePlano', true)
            ->assertSet('totalElementos', 1)
            ->assertSet('guardadoPor', $admin->name)
            ->assertDispatched('plano-guardado', mensaje: 'Plano guardado correctamente.')
            ->assertNotDispatched('plano-error')
            ->assertSee('Guardado ');

        $plano = PlanoEvento::where('pedido_id', $pedido->id)->firstOrFail();

        $this->assertSame($admin->id, $plano->user_id);
        $this->assertSame(1, $plano->totalElementos());
        $this->assertSame('Escenario principal', $plano->elementos()[0]['nombre']);
        $this->assertSame(1, PlanoEvento::where('pedido_id', $pedido->id)->count());
        $this->assertSame(2, PlanoEvento::count());
    }

    public function test_el_administrador_actualiza_un_plano_existente_sin_duplicarlo(): void
    {
        $admin = $this->admin();
        $pedido = $this->pedido(1);
        $plano = $pedido->plano()->firstOrFail();

        $contenido = $plano->contenido;
        array_pop($contenido['elementos']);
        $contenido['elementos'][0]['nombre'] = 'Pantalla LED renombrada';

        $this->actingAs($admin);

        Livewire::test(EditorPlano::class, ['pedido' => $pedido])
            ->call('guardar', $this->aJson($contenido))
            ->assertHasNoErrors()
            ->assertSet('totalElementos', 21)
            ->assertDispatched('plano-guardado');

        $this->assertSame(1, PlanoEvento::where('pedido_id', $pedido->id)->count());
        $this->assertSame(1, PlanoEvento::count());

        $actualizado = $plano->fresh();
        $this->assertSame(21, $actualizado->totalElementos());
        $this->assertSame('Pantalla LED renombrada', $actualizado->elementos()[0]['nombre']);
        $this->assertSame($admin->id, $actualizado->user_id);

        // Un segundo administrador guarda y queda registrado como último editor.
        $otroAdmin = User::factory()->create();
        $otroAdmin->assignRole('Administrador');

        $contenido['elementos'][0]['nombre'] = 'Pantalla LED principal';
        $this->actingAs($otroAdmin);

        Livewire::test(EditorPlano::class, ['pedido' => $pedido])
            ->call('guardar', $this->aJson($contenido))
            ->assertHasNoErrors()
            ->assertDispatched('plano-guardado');

        $actualizado = $plano->fresh();
        $this->assertSame($otroAdmin->id, $actualizado->user_id);
        $this->assertSame('Pantalla LED principal', $actualizado->elementos()[0]['nombre']);
        $this->assertSame(1, PlanoEvento::count());
    }

    public function test_guardar_rechaza_texto_vacio_json_invalido_y_plan_invalido(): void
    {
        $admin = $this->admin();
        $pedido = $this->pedido(2);

        $this->actingAs($admin);

        $componente = Livewire::test(EditorPlano::class, ['pedido' => $pedido]);

        // Texto vacío.
        $componente
            ->call('guardar', '   ')
            ->assertHasErrors(['contenido'])
            ->assertDispatched('plano-error', mensaje: 'El plano está vacío.')
            ->assertNotDispatched('plano-guardado');

        // Demasiado grande.
        $componente
            ->call('guardar', str_repeat('a', PlanoService::MAX_BYTES + 1))
            ->assertHasErrors(['contenido'])
            ->assertDispatched('plano-error', mensaje: 'El plano es demasiado grande para guardarse.')
            ->assertNotDispatched('plano-guardado');

        // JSON roto.
        $componente
            ->call('guardar', '{"version": 1,')
            ->assertHasErrors(['contenido'])
            ->assertDispatched('plano-error', mensaje: 'No se pudo leer el plano. Intentá de nuevo.')
            ->assertNotDispatched('plano-guardado');

        // JSON válido pero que no es un objeto/arreglo.
        $componente
            ->call('guardar', '"solo un texto"')
            ->assertHasErrors(['contenido'])
            ->assertDispatched('plano-error', mensaje: 'No se pudo leer el plano. Intentá de nuevo.')
            ->assertNotDispatched('plano-guardado');

        // Estructura inválida (versión no soportada y color inválido).
        $contenido = $this->contenido($pedido);
        $contenido['version'] = 99;
        $contenido['elementos'][0]['color'] = 'rojo';

        $componente
            ->call('guardar', $this->aJson($contenido))
            ->assertHasErrors(['contenido'])
            ->assertDispatched('plano-error')
            ->assertNotDispatched('plano-guardado')
            ->assertSet('existePlano', false);

        $this->assertSame(0, PlanoEvento::where('pedido_id', $pedido->id)->count());
    }

    public function test_el_deposito_no_puede_guardar_planos_aunque_invoque_el_metodo(): void
    {
        $deposito = $this->deposito();
        $pedidoNuevo = $this->pedido(2);
        $pedidoConPlano = $this->pedido(1);

        $this->actingAs($deposito);

        Livewire::test(EditorPlano::class, ['pedido' => $pedidoNuevo])
            ->call('guardar', $this->aJson($this->contenido($pedidoNuevo)))
            ->assertForbidden();

        $this->assertSame(0, PlanoEvento::where('pedido_id', $pedidoNuevo->id)->count());

        $contenido = $pedidoConPlano->plano->contenido;
        $contenido['elementos'] = [];

        Livewire::test(EditorPlano::class, ['pedido' => $pedidoConPlano])
            ->call('guardar', $this->aJson($contenido))
            ->assertForbidden();

        $this->assertSame(22, $pedidoConPlano->fresh()->plano->totalElementos());
    }
}
