<?php

namespace App\Enums;

enum TipoMovimiento: string
{
    case Alta = 'alta';
    case Ajuste = 'ajuste';
    case Incidencia = 'incidencia';
    case Resolucion = 'resolucion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alta => 'Alta',
            self::Ajuste => 'Ajuste',
            self::Incidencia => 'Incidencia',
            self::Resolucion => 'Resolución',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Alta => 'Ingreso inicial del producto al inventario.',
            self::Ajuste => 'Corrección manual del stock con motivo registrado.',
            self::Incidencia => 'Movimiento automático por una devolución con daño o faltante.',
            self::Resolucion => 'Resolución de una incidencia: reingreso a stock o baja definitiva.',
        };
    }

    /**
     * Clases de estilo para la etiqueta del tipo de movimiento.
     */
    public function clases(): string
    {
        return match ($this) {
            self::Alta => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
            self::Ajuste => 'bg-amber-50 text-amber-700 ring-amber-100',
            self::Incidencia => 'bg-rose-50 text-rose-700 ring-rose-100',
            self::Resolucion => 'bg-sky-50 text-sky-700 ring-sky-100',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::Alta => 'mas',
            self::Ajuste => 'ajustar',
            self::Incidencia => 'alerta',
            self::Resolucion => 'check-circulo',
        };
    }
}
