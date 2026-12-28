<?php

namespace App\Models;

use Database\Factories\PedidoItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pedido_id',
    'producto_id',
    'cantidad',
    'cantidad_trasladada',
    'cantidad_devuelta',
    'cantidad_transferida',
    'cantidad_danada',
    'cantidad_faltante',
])]
class PedidoItem extends Model
{
    /** @use HasFactory<PedidoItemFactory> */
    use HasFactory;

    protected $table = 'pedido_items';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'cantidad_trasladada' => 'integer',
            'cantidad_devuelta' => 'integer',
            'cantidad_transferida' => 'integer',
            'cantidad_danada' => 'integer',
            'cantidad_faltante' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pedido, $this>
     */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * @return HasMany<Incidencia, $this>
     */
    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'pedido_item_id');
    }

    /**
     * @return HasMany<TrasladoDirecto, $this>
     */
    public function trasladosEnviados(): HasMany
    {
        return $this->hasMany(TrasladoDirecto::class, 'pedido_item_origen_id');
    }

    /**
     * @return HasMany<TrasladoDirecto, $this>
     */
    public function trasladosRecibidos(): HasMany
    {
        return $this->hasMany(TrasladoDirecto::class, 'pedido_item_destino_id');
    }

    /**
     * Unidades que todavía no volvieron al depósito ni fueron dadas de baja.
     */
    public function pendienteDeDevolucion(): int
    {
        return max(
            0,
            (int) $this->cantidad
                - (int) $this->cantidad_devuelta
                - (int) $this->cantidad_transferida
                - (int) $this->cantidad_danada
                - (int) $this->cantidad_faltante,
        );
    }

    /**
     * Unidades que deben salir del depósito para este pedido.
     */
    public function necesidadDesdeDeposito(): int
    {
        return max(0, (int) $this->cantidad - (int) $this->cantidad_trasladada);
    }
}
