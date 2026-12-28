<?php

namespace Tests\Feature;

use App\Livewire\GestionUsuarios;
use App\Models\User;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionUsuariosTest extends TestCase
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

    public function test_el_administrador_ve_el_listado_de_usuarios(): void
    {
        $this->actingAs($this->admin())
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertSee('Camila Fernández')
            ->assertSee('Martín Gómez')
            ->assertSee('admin@displaysur.com.ar')
            ->assertSee('deposito@displaysur.com.ar');
    }

    public function test_el_deposito_no_puede_acceder_a_la_gestion_de_usuarios(): void
    {
        $this->actingAs($this->deposito())
            ->get(route('usuarios.index'))
            ->assertForbidden();

        $this->actingAs($this->deposito());
        Livewire::test(GestionUsuarios::class)->assertForbidden();
    }

    public function test_el_administrador_puede_crear_un_usuario_con_rol_deposito(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirCrear')
            ->assertSet('modalAbierto', true)
            ->assertSet('rol', 'Deposito')
            ->set('nombre', '  Lucía Romero  ')
            ->set('email', '  LUCIA@displaysur.com.ar ')
            ->set('rol', 'Deposito')
            ->set('password', 'ClaveSegura123')
            ->set('password_confirmation', 'ClaveSegura123')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Usuario creado correctamente.');

        $nuevo = User::where('email', 'lucia@displaysur.com.ar')->firstOrFail();

        $this->assertSame('Lucía Romero', $nuevo->name);
        $this->assertTrue($nuevo->hasRole('Deposito'));
        $this->assertTrue(Hash::check('ClaveSegura123', $nuevo->password));
        $this->assertDatabaseHas('users', ['email' => 'lucia@displaysur.com.ar']);
    }

    public function test_el_administrador_puede_crear_otro_administrador(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirCrear')
            ->set('nombre', 'Diego Suárez')
            ->set('email', 'diego@displaysur.com.ar')
            ->set('rol', 'Administrador')
            ->set('password', 'OtraClave123')
            ->set('password_confirmation', 'OtraClave123')
            ->call('guardar')
            ->assertHasNoErrors();

        $nuevo = User::where('email', 'diego@displaysur.com.ar')->firstOrFail();
        $this->assertTrue($nuevo->esAdministrador());
        $this->assertSame('Administrador', $nuevo->etiquetaRol());
    }

    public function test_la_creacion_valida_los_campos_obligatorios_y_el_formato(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirCrear')
            ->set('nombre', '')
            ->set('email', '')
            ->set('rol', '')
            ->set('password', '')
            ->set('password_confirmation', '')
            ->call('guardar')
            ->assertHasErrors([
                'nombre' => 'required',
                'email' => 'required',
                'rol' => 'required',
                'password' => 'required',
            ]);

        Livewire::test(GestionUsuarios::class)
            ->call('abrirCrear')
            ->set('nombre', 'Ana')
            ->set('email', 'no-es-un-correo')
            ->set('rol', 'Superadmin')
            ->set('password', 'corta')
            ->set('password_confirmation', 'distinta')
            ->call('guardar')
            ->assertHasErrors([
                'email' => 'email',
                'rol' => 'in',
                'password' => ['min', 'confirmed'],
            ]);
    }

    public function test_no_se_puede_repetir_el_correo_de_otro_usuario(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirCrear')
            ->set('nombre', 'Repetido')
            ->set('email', 'DEPOSITO@displaysur.com.ar')
            ->set('rol', 'Deposito')
            ->set('password', 'ClaveSegura123')
            ->set('password_confirmation', 'ClaveSegura123')
            ->call('guardar')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_editar_un_usuario_sin_contrasena_conserva_la_actual(): void
    {
        $objetivo = $this->deposito();
        $hashOriginal = $objetivo->password;

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirEditar', $objetivo->id)
            ->assertSet('modalAbierto', true)
            ->assertSet('nombre', 'Martín Gómez')
            ->assertSet('rol', 'Deposito')
            ->set('nombre', 'Martín Gómez Díaz')
            ->set('email', 'martin@displaysur.com.ar')
            ->set('rol', 'Administrador')
            ->set('password', '')
            ->set('password_confirmation', '')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('modalAbierto', false)
            ->assertSee('Usuario actualizado correctamente.');

        $objetivo->refresh();

        $this->assertSame('Martín Gómez Díaz', $objetivo->name);
        $this->assertSame('martin@displaysur.com.ar', $objetivo->email);
        $this->assertTrue($objetivo->esAdministrador());
        $this->assertSame($hashOriginal, $objetivo->password);
    }

    public function test_editar_un_usuario_con_nueva_contrasena_la_actualiza(): void
    {
        $objetivo = $this->deposito();

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirEditar', $objetivo->id)
            ->set('password', 'NuevaClave456')
            ->set('password_confirmation', 'NuevaClave456')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NuevaClave456', $objetivo->fresh()->password));
        $this->assertFalse(Hash::check(UsuariosDemoSeeder::PASSWORD_DEMO, $objetivo->fresh()->password));
    }

    public function test_editar_valida_correo_duplicado_y_contrasena_corta(): void
    {
        $objetivo = $this->deposito();

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirEditar', $objetivo->id)
            ->set('email', 'admin@displaysur.com.ar')
            ->set('password', '123')
            ->set('password_confirmation', '123')
            ->call('guardar')
            ->assertHasErrors(['email' => 'unique', 'password' => 'min']);

        $this->assertSame('deposito@displaysur.com.ar', $objetivo->fresh()->email);
    }

    public function test_el_administrador_no_puede_quitarse_su_propio_rol(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        Livewire::test(GestionUsuarios::class)
            ->call('abrirEditar', $admin->id)
            ->set('rol', 'Deposito')
            ->call('guardar')
            ->assertHasErrors('rol')
            ->assertSet('modalAbierto', true);

        $this->assertTrue($admin->fresh()->esAdministrador());
    }

    public function test_el_administrador_no_puede_eliminarse_a_si_mismo(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        Livewire::test(GestionUsuarios::class)
            ->call('pedirEliminar', $admin->id)
            ->assertSet('eliminarId', null)
            ->assertSee('No podés eliminar tu propio usuario.')
            ->set('eliminarId', $admin->id)
            ->call('eliminar')
            ->assertSee('No podés eliminar tu propio usuario.');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_el_administrador_puede_eliminar_a_otro_usuario_y_su_asignacion_de_rol(): void
    {
        $objetivo = $this->deposito();

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('pedirEliminar', $objetivo->id)
            ->assertSet('eliminarId', $objetivo->id)
            ->assertSet('eliminarNombre', 'Martín Gómez')
            ->call('eliminar')
            ->assertSet('eliminarId', null)
            ->assertSee('Usuario eliminado correctamente.');

        $this->assertDatabaseMissing('users', ['id' => $objetivo->id]);
        $this->assertDatabaseMissing('model_has_roles', [
            'model_id' => $objetivo->id,
            'model_type' => User::class,
        ]);
    }

    public function test_cancelar_la_eliminacion_no_borra_al_usuario(): void
    {
        $objetivo = $this->deposito();

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('pedirEliminar', $objetivo->id)
            ->call('cancelarEliminar')
            ->assertSet('eliminarId', null);

        $this->assertDatabaseHas('users', ['id' => $objetivo->id]);
    }

    public function test_el_listado_se_puede_buscar_y_filtrar_por_rol(): void
    {
        $otroAdmin = User::factory()->create(['name' => 'Ana Administradora', 'email' => 'ana@displaysur.com.ar']);
        $otroAdmin->assignRole('Administrador');

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->set('busqueda', 'Ana')
            ->assertSee('Ana Administradora')
            ->assertDontSee('Martín Gómez')
            ->set('busqueda', '')
            ->set('filtroRol', 'Administrador')
            ->assertSee('Ana Administradora')
            ->assertSee('Camila Fernández')
            ->assertDontSee('Martín Gómez')
            ->call('limpiarFiltros')
            ->assertSet('busqueda', '')
            ->assertSet('filtroRol', '')
            ->assertSee('Martín Gómez');
    }

    public function test_el_listado_muestra_un_estado_vacio_cuando_no_hay_resultados(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->set('busqueda', 'nombre-que-no-existe')
            ->assertSee('No encontramos usuarios con esos filtros')
            ->assertDontSee('Camila Fernández');
    }

    public function test_cerrar_el_modal_limpia_errores_y_campos(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('abrirCrear')
            ->set('nombre', 'Sin guardar')
            ->call('guardar')
            ->assertHasErrors(['email', 'password'])
            ->call('cerrarModal')
            ->assertSet('modalAbierto', false)
            ->assertSet('nombre', '')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('users', ['name' => 'Sin guardar']);
    }

    public function test_borrar_un_usuario_elimina_sus_relaciones_de_permisos(): void
    {
        $objetivo = $this->deposito();

        $this->actingAs($this->admin());

        Livewire::test(GestionUsuarios::class)
            ->call('pedirEliminar', $objetivo->id)
            ->call('eliminar');

        $this->assertSame(0, DB::table('model_has_roles')->where('model_id', $objetivo->id)->count());
    }
}
