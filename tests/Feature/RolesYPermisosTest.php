<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesYPermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_se_crean_los_roles_administrador_y_deposito(): void
    {
        $this->assertNotNull(Role::findByName('Administrador', 'web'));
        $this->assertNotNull(Role::findByName('Deposito', 'web'));
        $this->assertCount(2, Role::all());
    }

    public function test_el_administrador_tiene_todos_los_permisos(): void
    {
        $administrador = Role::findByName(Rol::Administrador->value, 'web');

        $this->assertEqualsCanonicalizing(
            RolesYPermisosSeeder::todosLosPermisos(),
            $administrador->permissions->pluck('name')->all(),
        );
    }

    public function test_el_rol_deposito_tiene_solo_los_permisos_operativos(): void
    {
        $deposito = Role::findByName(Rol::Deposito->value, 'web');

        $this->assertEqualsCanonicalizing(
            RolesYPermisosSeeder::PERMISOS_DEPOSITO,
            $deposito->permissions->pluck('name')->all(),
        );
    }

    public function test_el_rol_deposito_no_puede_administrar_usuarios_pedidos_ni_planos(): void
    {
        $deposito = Role::findByName(Rol::Deposito->value, 'web');

        foreach ([
            'usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar',
            'pedidos.crear', 'pedidos.editar', 'pedidos.confirmar', 'pedidos.cancelar',
            'incidencias.resolver', 'planos.editar',
        ] as $permiso) {
            $this->assertFalse($deposito->hasPermissionTo($permiso), "Depósito no debería tener {$permiso}");
        }
    }

    public function test_el_administrador_puede_gestionar_usuarios_y_el_deposito_no(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Rol::Administrador->value);

        $deposito = User::factory()->create();
        $deposito->assignRole(Rol::Deposito->value);

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('update', $deposito));
        $this->assertTrue($admin->can('delete', $deposito));

        $this->assertFalse($deposito->can('viewAny', User::class));
        $this->assertFalse($deposito->can('create', User::class));
        $this->assertFalse($deposito->can('update', $admin));
        $this->assertFalse($deposito->can('delete', $admin));

        $this->actingAs($admin)->get(route('usuarios.index'))->assertOk();
        $this->actingAs($deposito)->get(route('usuarios.index'))->assertForbidden();
    }

    public function test_el_rol_tiene_etiquetas_en_espanol(): void
    {
        $this->assertSame('Administrador', Rol::Administrador->etiqueta());
        $this->assertSame('Depósito', Rol::Deposito->etiqueta());
        $this->assertSame(['Administrador', 'Deposito'], Rol::nombres());
    }
}
