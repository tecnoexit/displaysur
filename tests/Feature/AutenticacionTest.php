<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/inicio')->assertRedirect(route('login'));
        $this->get('/usuarios')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect('/inicio');
    }

    public function test_la_pantalla_de_login_se_muestra_en_espanol(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Ingresá a tu cuenta')
            ->assertSee('Correo electrónico')
            ->assertSee('Contraseña')
            ->assertSee('Ingresar');
    }

    public function test_un_usuario_puede_iniciar_sesion_con_sus_credenciales(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();

        $respuesta = $this->post(route('login.store'), [
            'email' => 'ADMIN@displaysur.com.ar',
            'password' => UsuariosDemoSeeder::PASSWORD_DEMO,
        ]);

        $respuesta->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_no_se_puede_iniciar_sesion_con_una_contrasena_incorrecta(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'admin@displaysur.com.ar',
                'password' => 'incorrecta',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(
            'Las credenciales no coinciden con nuestros registros.',
            session('errors')->first('email'),
        );
    }

    public function test_el_login_requiere_campos_validos(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->post(route('login.store'), ['email' => 'no-es-un-correo', 'password' => 'x'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_se_bloquean_los_intentos_repetidos_de_login(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'admin@displaysur.com.ar',
                'password' => 'incorrecta',
            ])->assertSessionHasErrors('email');
        }

        $respuesta = $this->post(route('login.store'), [
            'email' => 'admin@displaysur.com.ar',
            'password' => UsuariosDemoSeeder::PASSWORD_DEMO,
        ]);

        $respuesta->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_un_usuario_autenticado_no_puede_ver_el_login(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_un_usuario_puede_cerrar_sesion(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
