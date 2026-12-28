<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

class CategoriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('categorias.ver');
    }

    public function view(User $user, Categoria $categoria): bool
    {
        return $user->hasPermissionTo('categorias.ver');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('categorias.crear');
    }

    public function update(User $user, Categoria $categoria): bool
    {
        return $user->hasPermissionTo('categorias.editar');
    }

    public function delete(User $user, Categoria $categoria): bool
    {
        return $user->hasPermissionTo('categorias.eliminar');
    }
}
