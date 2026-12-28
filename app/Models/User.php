<?php

namespace App\Models;

use App\Enums\Rol;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function esAdministrador(): bool
    {
        return $this->hasRole(Rol::Administrador->value);
    }

    public function rolPrincipal(): ?Rol
    {
        $nombre = $this->roles->first()?->name;

        return $nombre ? Rol::tryFrom($nombre) : null;
    }

    public function etiquetaRol(): string
    {
        return $this->rolPrincipal()?->etiqueta() ?? 'Sin rol';
    }

    protected function iniciales(): Attribute
    {
        return Attribute::get(function (): string {
            $partes = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if ($partes === []) {
                return '?';
            }

            if (count($partes) === 1) {
                return mb_strtoupper(mb_substr($partes[0], 0, 2));
            }

            return mb_strtoupper(
                mb_substr($partes[0], 0, 1).mb_substr($partes[array_key_last($partes)], 0, 1)
            );
        });
    }
}
