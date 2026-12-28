<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_el_administrador_ve_las_estadisticas_y_el_acceso_a_usuarios(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Usuarios totales')
            ->assertSee('Administradores')
            ->assertSee('Depósito')
            ->assertSee('Gestionar usuarios')
            ->assertSee('Estado del proyecto')
            ->assertSee('Base y roles')
            ->assertSee('5 de 5 completadas')
            ->assertSee('Implementación completa')
            ->assertSee('Las cinco etapas están completadas y probadas.')
            ->assertSee('Plano del evento')
            ->assertSee('Editor táctil, JSON, exportación PNG e impresión.')
            ->assertSee('Plano táctil, exportación PNG e impresión')
            ->assertSee('Resumen de planos del evento', false)
            ->assertSee('Plano del evento')
            ->assertSee('Elementos dibujados')
            ->assertSee('Con plano')
            ->assertSee('Sin plano')
            ->assertSee('Ver planos')
            ->assertSee('Ir a Planos')
            ->assertSee('Stock consolidado del catálogo')
            ->assertSee('Reservas activas y salidas programadas.')
            ->assertSee('Devoluciones e incidencias')
            ->assertSee('Ver devoluciones')
            ->assertSee('Ir a Pedidos')
            ->assertSee('Ir a Devoluciones')
            ->assertSee('Ir al depósito')
            ->assertSee(route('productos.index'))
            ->assertSee(route('categorias.index'))
            ->assertSee(route('movimientos.index'))
            ->assertSee(route('pedidos.index'))
            ->assertSee(route('devoluciones.index'))
            ->assertSee(route('planos.index'))
            ->assertSee(route('usuarios.index'))
            ->assertDontSee('4 de 5 completadas')
            ->assertDontSee('Implementación en marcha')
            ->assertDontSee('Etapa 5');
    }

    public function test_el_deposito_ve_su_panel_sin_acceso_a_usuarios(): void
    {
        $deposito = User::where('email', 'deposito@displaysur.com.ar')->firstOrFail();

        $this->actingAs($deposito)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tu acceso')
            ->assertSee('No incluido en tu rol')
            ->assertSee('Stock consolidado del catálogo')
            ->assertSee('Ver movimientos')
            ->assertSee('Ir a Pedidos')
            ->assertSee('Ir a Devoluciones')
            ->assertSee('Ir a Planos')
            ->assertSee('Ir al depósito')
            ->assertSee('Devoluciones e incidencias')
            ->assertSee('Estado del proyecto')
            ->assertSee('5 de 5 completadas')
            ->assertSee('Implementación completa')
            ->assertSee('Las cinco etapas están completadas y probadas.')
            ->assertSee('Plano del evento')
            ->assertSee('Elementos dibujados')
            ->assertSee('Consulta e impresión:')
            ->assertSee(route('productos.index'))
            ->assertSee(route('categorias.index'))
            ->assertSee(route('movimientos.index'))
            ->assertSee(route('pedidos.index'))
            ->assertSee(route('devoluciones.index'))
            ->assertSee(route('planos.index'))
            ->assertDontSee('Usuarios totales')
            ->assertDontSee('Gestionar usuarios')
            ->assertDontSee('4 de 5 completadas')
            ->assertDontSee('Etapa 5')
            ->assertDontSee('Etapa 4')
            ->assertDontSee(route('usuarios.index'));
    }

    public function test_el_panel_muestra_la_fecha_en_espanol_y_la_zona_horaria_argentina(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();

        $this->travelTo(now()->setTimezone('America/Argentina/Buenos_Aires')->setDate(2026, 12, 27));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Domingo 27 de diciembre de 2026')
            ->assertSee('America/Argentina/Buenos_Aires');
    }
}
