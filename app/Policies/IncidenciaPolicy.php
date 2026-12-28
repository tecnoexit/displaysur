<?php

namespace App\Policies;

use App\Models\Incidencia;
use App\Models\User;

class IncidenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('incidencias.ver');
    }

    public function view(User $user, Incidencia $incidencia): bool
    {
        return $user->hasPermissionTo('incidencias.ver');
    }

    public function resolver(User $user, Incidencia $incidencia): bool
    {
        return $user->hasPermissionTo('incidencias.resolver');
    }
}
