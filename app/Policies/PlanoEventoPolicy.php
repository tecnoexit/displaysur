<?php

namespace App\Policies;

use App\Models\PlanoEvento;
use App\Models\User;

class PlanoEventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('planos.ver');
    }

    public function view(User $user, PlanoEvento $plano): bool
    {
        return $user->hasPermissionTo('planos.ver');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('planos.editar');
    }

    public function update(User $user, PlanoEvento $plano): bool
    {
        return $user->hasPermissionTo('planos.editar');
    }
}
