<?php

namespace App\Models;

use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'producto_id',
    'user_id',
    'tipo',
    'motivo',
    'stock_total_anterior',
    'stock_total_nuevo',
    'en_reparacion_anterior',
    'en_reparacion_nuevo',
    'fuera_servicio_anterior',
    'fuera_servicio_nuevo',
])]
class Movimiento extends Model
{
    use HasFactory;

    protected $table = 'movimientos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimiento::class,
            'stock_total_anterior' => 'integer',
            'stock_total_nuevo' => 'integer',
            'en_reparacion_anterior' => 'integer',
            'en_reparacion_nuevo' => 'integer',
            'fuera_servicio_anterior' => 'integer',
            'fuera_servicio_nuevo' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Devuelve solo los valores de stock que cambiaron en el movimiento.
     *
     * @return array<int, array{campo: string, anterior: int, nuevo: int, delta: int}>
     */
    public function cambios(): array
    {
        $campos = [
            ['campo' => 'Total', 'anterior' => $this->stock_total_anterior, 'nuevo' => $this->stock_total_nuevo],
            ['campo' => 'En reparación', 'anterior' => $this->en_reparacion_anterior, 'nuevo' => $this->en_reparacion_nuevo],
            ['campo' => 'Fuera de servicio', 'anterior' => $this->fuera_servicio_anterior, 'nuevo' => $this->fuera_servicio_nuevo],
        ];

        $cambios = [];

        foreach ($campos as $campo) {
            if ($campo['anterior'] === $campo['nuevo']) {
                continue;
            }

            $campo['delta'] = $campo['nuevo'] - $campo['anterior'];
            $cambios[] = $campo;
        }

        return $cambios;
    }
}
