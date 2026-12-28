<?php

namespace Database\Factories;

use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Movimiento>
 */
class MovimientoFactory extends Factory
{
    protected $model = Movimiento::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'producto_id' => Producto::factory(),
            'user_id' => User::factory(),
            'tipo' => TipoMovimiento::Ajuste,
            'motivo' => fake()->sentence(5),
            'stock_total_anterior' => 10,
            'stock_total_nuevo' => 12,
            'en_reparacion_anterior' => 0,
            'en_reparacion_nuevo' => 0,
            'fuera_servicio_anterior' => 0,
            'fuera_servicio_nuevo' => 0,
        ];
    }

    public function alta(): static
    {
        return $this->state(fn (): array => [
            'tipo' => TipoMovimiento::Alta,
            'stock_total_anterior' => 0,
            'stock_total_nuevo' => 10,
        ]);
    }
}
