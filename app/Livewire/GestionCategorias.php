<?php

namespace App\Livewire;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class GestionCategorias extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public bool $modalAbierto = false;

    public ?int $categoriaId = null;

    public string $nombre = '';

    public string $descripcion = '';

    public ?int $eliminarId = null;

    public string $eliminarNombre = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Categoria::class);
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda');
        $this->resetPage();
    }

    public function abrirCrear(): void
    {
        $this->authorize('create', Categoria::class);

        $this->resetValidation();
        $this->reset('categoriaId', 'nombre', 'descripcion');
        $this->modalAbierto = true;
    }

    public function abrirEditar(int $id): void
    {
        $categoria = Categoria::findOrFail($id);
        $this->authorize('update', $categoria);

        $this->resetValidation();
        $this->categoriaId = $categoria->id;
        $this->nombre = $categoria->nombre;
        $this->descripcion = $categoria->descripcion ?? '';
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->modalAbierto = false;
        $this->resetValidation();
        $this->reset('categoriaId', 'nombre', 'descripcion');
    }

    public function guardar(): void
    {
        $esEdicion = $this->categoriaId !== null;
        $categoria = $esEdicion ? Categoria::findOrFail($this->categoriaId) : null;

        $this->authorize($esEdicion ? 'update' : 'create', $categoria ?? Categoria::class);

        $this->nombre = trim($this->nombre);
        $this->descripcion = trim($this->descripcion);

        $datos = $this->validate([
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('categorias', 'nombre')->ignore($this->categoriaId),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $descripcion = filled($datos['descripcion'] ?? null) ? $datos['descripcion'] : null;

        if ($categoria) {
            $categoria->update([
                'nombre' => $datos['nombre'],
                'descripcion' => $descripcion,
            ]);

            session()->flash('exito', 'Categoría actualizada correctamente.');
        } else {
            Categoria::create([
                'nombre' => $datos['nombre'],
                'descripcion' => $descripcion,
            ]);

            session()->flash('exito', 'Categoría creada correctamente.');
            $this->resetPage();
        }

        $this->cerrarModal();
    }

    public function pedirEliminar(int $id): void
    {
        $categoria = Categoria::withCount('productos')->findOrFail($id);
        $this->authorize('delete', $categoria);

        if ($categoria->productos_count > 0) {
            $cantidad = $categoria->productos_count;
            $texto = $cantidad === 1 ? '1 producto asociado' : "{$cantidad} productos asociados";

            session()->flash('error', "No se puede eliminar la categoría porque tiene {$texto}. Reasigná o eliminá esos productos primero.");

            return;
        }

        $this->resetValidation();
        $this->eliminarId = $categoria->id;
        $this->eliminarNombre = $categoria->nombre;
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

        $categoria = Categoria::withCount('productos')->findOrFail($this->eliminarId);
        $this->authorize('delete', $categoria);

        if ($categoria->productos_count > 0) {
            $this->cancelarEliminar();
            session()->flash('error', 'No se puede eliminar la categoría porque tiene productos asociados.');

            return;
        }

        DB::transaction(function () use ($categoria): void {
            $categoria->delete();
        });

        $this->cancelarEliminar();
        $this->resetPage();
        session()->flash('exito', 'Categoría eliminada correctamente.');
    }

    public function render()
    {
        $this->authorize('viewAny', Categoria::class);

        $texto = trim($this->busqueda);

        $categorias = Categoria::query()
            ->withCount('productos')
            ->when($texto !== '', function ($consulta) use ($texto): void {
                $consulta->where(function ($sub) use ($texto): void {
                    $sub->where('nombre', 'like', "%{$texto}%")
                        ->orWhere('descripcion', 'like', "%{$texto}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(8);

        return view('livewire.gestion-categorias', [
            'categorias' => $categorias,
            'hayFiltros' => $texto !== '',
            'totalCategorias' => Categoria::count(),
            'totalProductos' => Producto::count(),
        ]);
    }
}
