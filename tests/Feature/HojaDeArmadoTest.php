<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HojaDeArmadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_la_hoja_de_armado_requiere_autenticacion_y_permiso(): void
    {
        $pedido = Pedido::firstOrFail();
        $this->get(route('pedidos.hoja-de-armado', $pedido))->assertRedirect(route('login'));

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso)->get(route('pedidos.hoja-de-armado', $pedido))->assertForbidden();
    }

    public function test_administrador_y_deposito_pueden_imprimir_la_hoja_con_todos_los_datos(): void
    {
        $pedido = Pedido::where('codigo', 'PED-'.now()->year.'-0002')->firstOrFail();

        foreach (['admin@displaysur.com.ar', 'deposito@displaysur.com.ar'] as $correo) {
            $usuario = User::where('email', $correo)->firstOrFail();

            $this->actingAs($usuario)
                ->get(route('pedidos.hoja-de-armado', $pedido))
                ->assertOk()
                ->assertSee('Hoja de armado')
                ->assertSee('Displaysur')
                ->assertSee('Alquiler de equipos para eventos')
                ->assertSee($pedido->codigo)
                ->assertSee($pedido->cliente)
                ->assertSee($pedido->evento)
                ->assertSee($pedido->lugar)
                ->assertSee($pedido->fechaSalidaFormateada())
                ->assertSee($pedido->fechaDevolucionFormateada())
                ->assertSee('MIC-MANO')
                ->assertSee('Micrófono inalámbrico de mano')
                ->assertSee('Imprimir hoja')
                ->assertSee('Preparado por')
                ->assertSee('Retirado por');
        }
    }

    public function test_un_pedido_inexistente_devuelve_404(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('pedidos.hoja-de-armado', 999999))
            ->assertNotFound();
    }
}
