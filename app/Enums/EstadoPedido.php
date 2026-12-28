<?php

namespace App\Enums;

enum EstadoPedido: string
{
    case Borrador = 'borrador';
    case Confirmado = 'confirmado';
    case Preparado = 'preparado';
    case EnEvento = 'en_evento';
    case Cerrado = 'cerrado';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Confirmado => 'Confirmado',
            self::Preparado => 'Preparado',
            self::EnEvento => 'En evento',
            self::Cerrado => 'Cerrado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Borrador => 'Pedido en armado: todavía no compromete stock.',
            self::Confirmado => 'Reserva confirmada: ocupa stock en las fechas del evento.',
            self::Preparado => 'Equipos preparados en el depósito, listos para el despacho.',
            self::EnEvento => 'Equipos despachados y pendientes de devolución.',
            self::Cerrado => 'Devolución finalizada; las incidencias pueden quedar pendientes de resolución.',
            self::Cancelado => 'Pedido dado de baja sin comprometer stock.',
        };
    }

    /**
     * Clases de estilo para la etiqueta de estado.
     */
    public function clases(): string
    {
        return match ($this) {
            self::Borrador => 'bg-slate-100 text-slate-700',
            self::Confirmado => 'bg-sky-50 text-sky-700',
            self::Preparado => 'bg-violet-50 text-violet-700',
            self::EnEvento => 'bg-brand-50 text-brand-700',
            self::Cerrado => 'bg-emerald-50 text-emerald-700',
            self::Cancelado => 'bg-rose-50 text-rose-700',
        };
    }

    public function esEditable(): bool
    {
        return in_array($this, [self::Borrador, self::Confirmado], true);
    }

    public function esCancelable(): bool
    {
        return in_array($this, [self::Borrador, self::Confirmado], true);
    }

    public function comprometeStock(): bool
    {
        return in_array($this, [self::Confirmado, self::Preparado, self::EnEvento], true);
    }

    /**
     * @return array<int, string>
     */
    public static function nombres(): array
    {
        return array_map(fn (self $estado) => $estado->value, self::cases());
    }
}
