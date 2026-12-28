<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(8, 40);

        return [
            'categoria_id' => Categoria::factory(),
            'nombre' => Str::limit(ucfirst(fake()->words(3, true)), 120, ''),
            'codigo' => strtoupper(fake()->unique()->bothify('EQ-###-??')),
            'descripcion' => fake()->sentence(12),
            'stock_total' => $total,
            'en_reparacion' => fake()->numberBetween(0, 2),
            'fuera_servicio' => fake()->numberBetween(0, 2),
        ];
    }

    public function sinStock(): static
    {
        return $this->state(fn (): array => [
            'stock_total' => 0,
            'en_reparacion' => 0,
            'fuera_servicio' => 0,
        ]);
    }

    public function todoNoDisponible(): static
    {
        return $this->state(fn (): array => [
            'stock_total' => 4,
            'en_reparacion' => 2,
            'fuera_servicio' => 2,
        ]);
    }
}
