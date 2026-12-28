<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\User;

class PedidoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('pedidos.ver');
    }

    public function view(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.ver');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('pedidos.crear');
    }

    public function update(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.editar');
    }

    public function confirmar(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.confirmar');
    }

    public function cancelar(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.cancelar');
    }

    public function preparar(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.preparar');
    }

    public function despachar(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.despachar');
    }

    public function cerrar(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.cerrar');
    }

    public function imprimir(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('pedidos.imprimir');
    }

    public function registrarDevolucion(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('devoluciones.registrar');
    }

    public function registrarTraslado(User $user, Pedido $pedido): bool
    {
        return $user->hasPermissionTo('traslados.registrar');
    }
}
