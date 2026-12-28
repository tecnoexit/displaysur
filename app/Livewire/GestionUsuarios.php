<?php

namespace App\Livewire;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class GestionUsuarios extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $filtroRol = '';

    public bool $modalAbierto = false;

    public ?int $usuarioId = null;

    public string $nombre = '';

    public string $email = '';

    public string $rol = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?int $eliminarId = null;

    public string $eliminarNombre = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroRol(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda', 'filtroRol');
        $this->resetPage();
    }

    public function abrirCrear(): void
    {
        $this->authorize('create', User::class);

        $this->resetValidation();
        $this->reset('usuarioId', 'nombre', 'email', 'password', 'password_confirmation', 'rol');
        $this->rol = Rol::Deposito->value;
        $this->modalAbierto = true;
    }

    public function abrirEditar(int $id): void
    {
        $usuario = User::with('roles')->findOrFail($id);
        $this->authorize('update', $usuario);

        $this->resetValidation();
        $this->reset('password', 'password_confirmation');

        $this->usuarioId = $usuario->id;
        $this->nombre = $usuario->name;
        $this->email = $usuario->email;
        $this->rol = $usuario->rolPrincipal()?->value ?? Rol::Deposito->value;
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->modalAbierto = false;
        $this->resetValidation();
        $this->reset('usuarioId', 'nombre', 'email', 'rol', 'password', 'password_confirmation');
    }

    public function guardar(): void
    {
        $esEdicion = $this->usuarioId !== null;
        $objetivo = $esEdicion ? User::with('roles')->findOrFail($this->usuarioId) : null;

        $this->authorize($esEdicion ? 'update' : 'create', $objetivo ?? User::class);

        $this->nombre = trim($this->nombre);
        $this->email = mb_strtolower(trim($this->email));

        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->usuarioId),
            ],
            'rol' => ['required', Rule::in(Rol::nombres())],
            'password' => [
                $esEdicion ? 'nullable' : 'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $rolNuevo = Rol::from($datos['rol']);

        if ($objetivo) {
            if ($objetivo->id === auth()->id() && $rolNuevo !== Rol::Administrador) {
                $this->addError('rol', 'No podés quitarte el rol de Administrador a vos mismo.');

                return;
            }

            if (
                $objetivo->esAdministrador()
                && $rolNuevo !== Rol::Administrador
                && User::role(Rol::Administrador->value)->count() <= 1
            ) {
                $this->addError('rol', 'Tiene que existir al menos un usuario Administrador.');

                return;
            }

            DB::transaction(function () use ($objetivo, $datos, $rolNuevo): void {
                $objetivo->name = $datos['nombre'];
                $objetivo->email = $datos['email'];

                if (filled($datos['password'] ?? null)) {
                    $objetivo->password = $datos['password'];
                }

                $objetivo->save();
                $objetivo->syncRoles([$rolNuevo->value]);
            });

            session()->flash('exito', 'Usuario actualizado correctamente.');
        } else {
            DB::transaction(function () use ($datos, $rolNuevo): void {
                $nuevo = User::create([
                    'name' => $datos['nombre'],
                    'email' => $datos['email'],
                    'password' => $datos['password'],
                ]);

                $nuevo->syncRoles([$rolNuevo->value]);
            });

            session()->flash('exito', 'Usuario creado correctamente.');
            $this->resetPage();
        }

        $this->cerrarModal();
    }

    public function pedirEliminar(int $id): void
    {
        $objetivo = User::with('roles')->findOrFail($id);
        $this->authorize('delete', $objetivo);

        if ($objetivo->id === auth()->id()) {
            session()->flash('error', 'No podés eliminar tu propio usuario.');

            return;
        }

        if ($objetivo->esAdministrador() && User::role(Rol::Administrador->value)->count() <= 1) {
            session()->flash('error', 'Tiene que existir al menos un usuario Administrador.');

            return;
        }

        $this->resetValidation();
        $this->eliminarId = $objetivo->id;
        $this->eliminarNombre = $objetivo->name;
    }

    public function cancelarEliminar(): void
    {
        $this->reset('eliminarId', 'eliminarNombre');
    }

    public function eliminar(): void
    {
        if ($this->eliminarId === null) {
            return;
        }

        $objetivo = User::with('roles')->findOrFail($this->eliminarId);
        $this->authorize('delete', $objetivo);

        if ($objetivo->id === auth()->id()) {
            $this->cancelarEliminar();
            session()->flash('error', 'No podés eliminar tu propio usuario.');

            return;
        }

        if ($objetivo->esAdministrador() && User::role(Rol::Administrador->value)->count() <= 1) {
            $this->cancelarEliminar();
            session()->flash('error', 'Tiene que existir al menos un usuario Administrador.');

            return;
        }

        DB::transaction(function () use ($objetivo): void {
            $objetivo->syncRoles([]);
            $objetivo->delete();
        });

        $this->cancelarEliminar();
        $this->resetPage();
        session()->flash('exito', 'Usuario eliminado correctamente.');
    }

    public function render()
    {
        $this->authorize('viewAny', User::class);

        $texto = trim($this->busqueda);
        $filtroValido = in_array($this->filtroRol, Rol::nombres(), true) ? $this->filtroRol : '';

        $usuarios = User::query()
            ->with('roles')
            ->when($texto !== '', function ($consulta) use ($texto): void {
                $consulta->where(function ($sub) use ($texto): void {
                    $sub->where('name', 'like', "%{$texto}%")
                        ->orWhere('email', 'like', "%{$texto}%");
                });
            })
            ->when($filtroValido !== '', function ($consulta) use ($filtroValido): void {
                $consulta->whereHas('roles', fn ($rol) => $rol->where('name', $filtroValido));
            })
            ->orderBy('name')
            ->paginate(8);

        return view('livewire.gestion-usuarios', [
            'usuarios' => $usuarios,
            'roles' => Rol::cases(),
            'hayFiltros' => $texto !== '' || $filtroValido !== '',
        ]);
    }
}
