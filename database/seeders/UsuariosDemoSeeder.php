<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsuariosDemoSeeder extends Seeder
{
    public const PASSWORD_DEMO = 'Displaysur2026!';

    public function run(): void
    {
        $usuarios = [
            ['name' => 'Camila Fernández', 'email' => 'admin@displaysur.com.ar', 'rol' => Rol::Administrador],
            ['name' => 'Martín Gómez', 'email' => 'deposito@displaysur.com.ar', 'rol' => Rol::Deposito],
        ];

        foreach ($usuarios as $datos) {
            $usuario = User::firstOrCreate(
                ['email' => $datos['email']],
                ['name' => $datos['name'], 'password' => self::PASSWORD_DEMO],
            );

            if (! $usuario->hasRole($datos['rol']->value)) {
                $usuario->syncRoles([$datos['rol']->value]);
            }
        }
    }
}
