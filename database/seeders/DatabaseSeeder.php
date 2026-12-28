<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesYPermisosSeeder::class,
            UsuariosDemoSeeder::class,
            InventarioDemoSeeder::class,
            PedidosDemoSeeder::class,
            DevolucionesDemoSeeder::class,
            PlanosDemoSeeder::class,
        ]);
    }
}
