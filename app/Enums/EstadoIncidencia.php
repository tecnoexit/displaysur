<?php

namespace App\Enums;

enum EstadoIncidencia: string
{
    case Pendiente = 'pendiente';
    case Reingreso = 'reingreso';
    case Baja = 'baja';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Reingreso => 'Reingreso a stock',
            self::Baja => 'Baja definitiva',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Pendiente => 'Daño o faltante registrado en una devolución, a la espera de resolución.',
            self::Reingreso => 'La unidad se recuperó y volvió al stock disponible.',
            self::Baja => 'La unidad se descartó o se confirmó su pérdida.',
        };
    }

    /**
     * Clases de estilo para la etiqueta de estado.
     */
    public function clases(): string
    {
        return match ($this) {
            self::Pendiente => 'bg-amber-50 text-amber-700',
            self::Reingreso => 'bg-emerald-50 text-emerald-700',
            self::Baja => 'bg-slate-200 text-slate-700',
        };
    }

    public function esPendiente(): bool
    {
        return $this === self::Pendiente;
    }

    /**
     * Resoluciones posibles para una incidencia pendiente.
     *
     * @return array<int, self>
     */
    public static function resoluciones(): array
    {
        return [self::Reingreso, self::Baja];
    }
}
