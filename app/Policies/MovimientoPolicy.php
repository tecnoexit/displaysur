<?php

namespace App\Policies;

use App\Models\Movimiento;
use App\Models\User;

class MovimientoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('movimientos.ver');
    }

    public function view(User $user, Movimiento $movimiento): bool
    {
        return $user->hasPermissionTo('movimientos.ver');
    }
}
