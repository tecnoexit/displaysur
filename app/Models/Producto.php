<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'categoria_id',
    'nombre',
    'codigo',
    'descripcion',
    'stock_total',
    'en_reparacion',
    'fuera_servicio',
])]
class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_total' => 'integer',
            'en_reparacion' => 'integer',
            'fuera_servicio' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    /**
     * @return HasMany<Movimiento, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'producto_id');
    }

    /**
     * @return HasMany<PedidoItem, $this>
     */
    public function pedidoItems(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'producto_id');
    }

    /**
     * @return HasMany<Incidencia, $this>
     */
    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'producto_id');
    }

    /**
     * @return HasMany<TrasladoDirecto, $this>
     */
    public function trasladosDirectos(): HasMany
    {
        return $this->hasMany(TrasladoDirecto::class, 'producto_id');
    }
}
