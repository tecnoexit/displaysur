<?php

namespace App\Models;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use Database\Factories\PedidoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'codigo',
    'cliente',
    'evento',
    'lugar',
    'contacto',
    'notas',
    'fecha_salida',
    'fecha_devolucion',
    'estado',
    'user_id',
])]
class Pedido extends Model
{
    /** @use HasFactory<PedidoFactory> */
    use HasFactory;

    protected $table = 'pedidos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_salida' => 'date',
            'fecha_devolucion' => 'date',
            'estado' => EstadoPedido::class,
        ];
    }

    /**
     * @return HasMany<PedidoItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'pedido_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Plano táctil del evento (uno por pedido).
     *
     * @return HasOne<PlanoEvento, $this>
     */
    public function plano(): HasOne
    {
        return $this->hasOne(PlanoEvento::class, 'pedido_id');
    }

    /**
     * @return HasMany<Incidencia, $this>
     */
    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'pedido_id');
    }

    /**
     * Traslados directos en los que este pedido entrega equipos.
     *
     * @return HasMany<TrasladoDirecto, $this>
     */
    public function trasladosEnviados(): HasMany
    {
        return $this->hasMany(TrasladoDirecto::class, 'pedido_origen_id');
    }

    /**
     * Traslados directos por los que este pedido recibe equipos.
     *
     * @return HasMany<TrasladoDirecto, $this>
     */
    public function trasladosRecibidos(): HasMany
    {
        return $this->hasMany(TrasladoDirecto::class, 'pedido_destino_id');
    }

    public function estado(): EstadoPedido
    {
        return $this->estado;
    }

    public function totalUnidades(): int
    {
        return (int) $this->items->sum('cantidad');
    }

    public function pendienteDeDevolucion(): int
    {
        return $this->items->sum(fn (PedidoItem $item) => $item->pendienteDeDevolucion());
    }

    public function seCierraConPendientesEnCero(): bool
    {
        return $this->pendienteDeDevolucion() === 0;
    }

    public function unidadesDevueltas(): int
    {
        return (int) $this->items->sum('cantidad_devuelta');
    }

    public function unidadesTransferidas(): int
    {
        return (int) $this->items->sum('cantidad_transferida');
    }

    public function unidadesDanadas(): int
    {
        return (int) $this->items->sum('cantidad_danada');
    }

    public function unidadesFaltantes(): int
    {
        return (int) $this->items->sum('cantidad_faltante');
    }

    public function unidadesTrasladadas(): int
    {
        return (int) $this->items->sum('cantidad_trasladada');
    }

    public function tieneIncidenciasPendientes(): bool
    {
        if ($this->relationLoaded('incidencias')) {
            return $this->incidencias->contains(fn (Incidencia $incidencia) => $incidencia->esPendiente());
        }

        return $this->incidencias()->where('estado', EstadoIncidencia::Pendiente->value)->exists();
    }

    public function fechaSalidaFormateada(): string
    {
        return $this->fecha_salida?->format('d/m/Y') ?? '';
    }

    public function fechaDevolucionFormateada(): string
    {
        return $this->fecha_devolucion?->format('d/m/Y') ?? '';
    }

    public function duracionEnDias(): int
    {
        if ($this->fecha_salida === null || $this->fecha_devolucion === null) {
            return 0;
        }

        return max(1, (int) $this->fecha_salida->diffInDays($this->fecha_devolucion));
    }
}
