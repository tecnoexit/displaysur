<?php

namespace App\Models;

use App\Enums\EstadoIncidencia;
use App\Enums\TipoIncidencia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pedido_id',
    'pedido_item_id',
    'producto_id',
    'tipo',
    'cantidad',
    'estado',
    'notas',
    'resolucion_notas',
    'user_id',
    'resuelto_por',
    'resuelta_en',
])]
class Incidencia extends Model
{
    use HasFactory;

    protected $table = 'incidencias';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoIncidencia::class,
            'estado' => EstadoIncidencia::class,
            'cantidad' => 'integer',
            'resuelta_en' => 'datetime',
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
     * @return BelongsTo<PedidoItem, $this>
     */
    public function pedidoItem(): BelongsTo
    {
        return $this->belongsTo(PedidoItem::class, 'pedido_item_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * Usuario que registró la incidencia durante la devolución.
     *
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Usuario que resolvió la incidencia.
     *
     * @return BelongsTo<User, $this>
     */
    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    public function esPendiente(): bool
    {
        return $this->estado === EstadoIncidencia::Pendiente;
    }

    public function codigo(): string
    {
        return 'INC-'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT);
    }
}
