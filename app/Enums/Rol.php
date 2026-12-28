<?php

namespace App\Enums;

enum Rol: string
{
    case Administrador = 'Administrador';
    case Deposito = 'Deposito';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Deposito => 'Depósito',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Administrador => 'Acceso total: usuarios, pedidos, planos, inventario y devoluciones.',
            self::Deposito => 'Inventario, salidas, devoluciones y consulta de pedidos y planos.',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function nombres(): array
    {
        return array_map(fn (self $rol) => $rol->value, self::cases());
    }
}
