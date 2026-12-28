<?php

namespace Database\Seeders;

use App\Enums\Rol;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesYPermisosSeeder extends Seeder
{
    /**
     * Permisos del sistema agrupados por módulo.
     *
     * @var array<string, array<int, string>>
     */
    public const PERMISOS = [
        'usuarios' => ['usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar'],
        'categorias' => ['categorias.ver', 'categorias.crear', 'categorias.editar', 'categorias.eliminar'],
        'productos' => ['productos.ver', 'productos.crear', 'productos.editar', 'productos.eliminar'],
        'stock' => ['stock.ajustar', 'movimientos.ver'],
        'pedidos' => [
            'pedidos.ver', 'pedidos.crear', 'pedidos.editar', 'pedidos.confirmar',
            'pedidos.cancelar', 'pedidos.preparar', 'pedidos.despachar', 'pedidos.cerrar',
            'pedidos.imprimir',
        ],
        'devoluciones' => ['devoluciones.registrar', 'traslados.registrar'],
        'incidencias' => ['incidencias.ver', 'incidencias.resolver'],
        'planos' => ['planos.ver', 'planos.editar'],
    ];

    /**
     * Permisos asignados al rol Depósito.
     *
     * @var array<int, string>
     */
    public const PERMISOS_DEPOSITO = [
        'categorias.ver', 'categorias.crear', 'categorias.editar', 'categorias.eliminar',
        'productos.ver', 'productos.crear', 'productos.editar', 'productos.eliminar',
        'stock.ajustar', 'movimientos.ver',
        'pedidos.ver', 'pedidos.preparar', 'pedidos.despachar', 'pedidos.cerrar', 'pedidos.imprimir',
        'devoluciones.registrar', 'traslados.registrar',
        'incidencias.ver',
        'planos.ver',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $todos = collect(self::PERMISOS)->flatten()->all();

        foreach ($todos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $administrador = Role::firstOrCreate(['name' => Rol::Administrador->value, 'guard_name' => 'web']);
        $administrador->syncPermissions($todos);

        $deposito = Role::firstOrCreate(['name' => Rol::Deposito->value, 'guard_name' => 'web']);
        $deposito->syncPermissions(self::PERMISOS_DEPOSITO);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array<int, string>
     */
    public static function todosLosPermisos(): array
    {
        return collect(self::PERMISOS)->flatten()->all();
    }
}
