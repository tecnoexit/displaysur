<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pedido_id', 'contenido', 'user_id'])]
class PlanoEvento extends Model
{
    protected $table = 'planes_evento';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contenido' => 'array',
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
     * Último usuario que guardó el plano.
     *
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function elementos(): array
    {
        $elementos = $this->contenido['elementos'] ?? [];

        return is_array($elementos) ? $elementos : [];
    }

    public function totalElementos(): int
    {
        return count($this->elementos());
    }
}
