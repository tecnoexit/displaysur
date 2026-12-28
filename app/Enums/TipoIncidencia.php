<?php

namespace App\Enums;

enum TipoIncidencia: string
{
    case Danado = 'danado';
    case Faltante = 'faltante';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Danado => 'Dañado',
            self::Faltante => 'Faltante',
        };
    }

    public function etiquetaPlural(): string
    {
        return match ($this) {
            self::Danado => 'Dañados',
            self::Faltante => 'Faltantes',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Danado => 'La unidad volvió con daños: queda en reparación hasta que se resuelva la incidencia.',
            self::Faltante => 'La unidad no volvió: se descuenta del stock total hasta que se resuelva la incidencia.',
        };
    }

    /**
     * Clases de estilo para la etiqueta del tipo.
     */
    public function clases(): string
    {
        return match ($this) {
            self::Danado => 'bg-rose-50 text-rose-700',
            self::Faltante => 'bg-amber-50 text-amber-700',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::Danado => 'alerta',
            self::Faltante => 'buscar',
        };
    }
}
