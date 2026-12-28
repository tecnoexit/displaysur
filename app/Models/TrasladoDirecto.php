<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pedido_origen_id',
    'pedido_destino_id',
    'pedido_item_origen_id',
    'pedido_item_destino_id',
    'producto_id',
    'cantidad',
    'fecha',
    'mismo_dia',
    'notas',
    'user_id',
])]
class TrasladoDirecto extends Model
{
    use HasFactory;

    protected $table = 'traslados_directos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha' => 'date',
            'mismo_dia' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Pedido, $this>
     */
    public function pedidoOrigen(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_origen_id');
    }

    /**
     * @return BelongsTo<Pedido, $this>
     */
    public function pedidoDestino(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_destino_id');
    }

    /**
     * @return BelongsTo<PedidoItem, $this>
     */
    public function itemOrigen(): BelongsTo
    {
        return $this->belongsTo(PedidoItem::class, 'pedido_item_origen_id');
    }

    /**
     * @return BelongsTo<PedidoItem, $this>
     */
    public function itemDestino(): BelongsTo
    {
        return $this->belongsTo(PedidoItem::class, 'pedido_item_destino_id');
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
}
