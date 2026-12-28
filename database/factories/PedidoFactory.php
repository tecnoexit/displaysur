<?php

namespace Database\Factories;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pedido>
 */
class PedidoFactory extends Factory
{
    protected $model = Pedido::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $salida = now()->addDays(fake()->numberBetween(2, 30))->startOfDay();

        return [
            'codigo' => 'PED-'.now()->year.'-'.strtoupper(fake()->unique()->bothify('??###')),
            'cliente' => fake()->company(),
            'evento' => ucfirst(fake()->words(3, true)),
            'lugar' => fake()->city().' · '.fake()->streetName(),
            'contacto' => fake()->name().' · '.fake()->phoneNumber(),
            'notas' => fake()->optional(0.3)->sentence(),
            'fecha_salida' => $salida->toDateString(),
            'fecha_devolucion' => $salida->copy()->addDays(fake()->numberBetween(1, 4))->toDateString(),
            'estado' => EstadoPedido::Borrador,
            'user_id' => User::factory(),
        ];
    }

    public function enEstado(EstadoPedido $estado): static
    {
        return $this->state(fn (): array => ['estado' => $estado]);
    }

    public function conFechas(string $salida, string $devolucion): static
    {
        return $this->state(fn (): array => [
            'fecha_salida' => $salida,
            'fecha_devolucion' => $devolucion,
        ]);
    }
}
