<?php

namespace App\Livewire;

use App\Models\Categoria;
use App\Models\Producto;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class GestionProductos extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $filtroCategoria = '';

    public bool $modalAbierto = false;

    public ?int $productoId = null;

    public string $nombre = '';

    public string $codigo = '';

    public string $categoriaId = '';

    public string $descripcion = '';

    public string $stockTotal = '0';

    public string $enReparacion = '0';

    public string $fueraServicio = '0';

    public ?int $ajusteId = null;

    public string $ajusteTotal = '0';

    public string $ajusteEnReparacion = '0';

    public string $ajusteFueraServicio = '0';

    public string $ajusteMotivo = '';

    public ?int $eliminarId = null;

    public string $eliminarNombre = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Producto::class);
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroCategoria(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda', 'filtroCategoria');
        $this->resetPage();
    }

    public function abrirCrear(): void
    {
        $this->authorize('create', Producto::class);

        $this->resetValidation();
        $this->reset(
            'productoId', 'nombre', 'codigo', 'descripcion',
            'stockTotal', 'enReparacion', 'fueraServicio',
        );

        $this->categoriaId = (string) (Categoria::query()->orderBy('nombre')->value('id') ?? '');
        $this->modalAbierto = true;
    }

    public function abrirEditar(int $id): void
    {
        $producto = Producto::findOrFail($id);
        $this->authorize('update', $producto);

        $this->resetValidation();
        $this->reset('stockTotal', 'enReparacion', 'fueraServicio');

        $this->productoId = $producto->id;
        $this->nombre = $producto->nombre;
        $this->codigo = $producto->codigo;
        $this->categoriaId = (string) $producto->categoria_id;
        $this->descripcion = $producto->descripcion ?? '';
        $this->modalAbierto = true;
    }

    public function cerrarModal(): void
    {
        $this->modalAbierto = false;
        $this->resetValidation();
        $this->reset(
            'productoId', 'nombre', 'codigo', 'categoriaId', 'descripcion',
            'stockTotal', 'enReparacion', 'fueraServicio',
        );
    }

    public function guardar(): void
    {
        $esEdicion = $this->productoId !== null;
        $producto = $esEdicion ? Producto::findOrFail($this->productoId) : null;

        $this->authorize($esEdicion ? 'update' : 'create', $producto ?? Producto::class);

        $this->nombre = trim($this->nombre);
        $this->codigo = mb_strtoupper(trim($this->codigo));
        $this->descripcion = trim($this->descripcion);

        $reglas = [
            'nombre' => ['required', 'string', 'max:120'],
            'codigo' => [
                'required', 'string', 'max:40',
                'regex:/^[A-Z0-9][A-Z0-9._-]*$/u',
                Rule::unique('productos', 'codigo')->ignore($this->productoId),
            ],
            'categoriaId' => ['required', 'integer', Rule::exists('categorias', 'id')],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ];

        if (! $esEdicion) {
            $reglas['stockTotal'] = ['required', 'integer', 'min:0', 'max:100000'];
            $reglas['enReparacion'] = ['required', 'integer', 'min:0', 'max:100000'];
            $reglas['fueraServicio'] = ['required', 'integer', 'min:0', 'max:100000'];
        }

        $datos = $this->validate($reglas, [
            'codigo.regex' => 'El código solo puede tener letras, números, puntos, guiones y guiones bajos.',
        ], [
            'nombre' => 'nombre',
            'codigo' => 'código',
            'categoriaId' => 'categoría',
            'descripcion' => 'descripción',
            'stockTotal' => 'stock total',
            'enReparacion' => 'unidades en reparación',
            'fueraServicio' => 'unidades fuera de servicio',
        ]);

        $descripcion = filled($datos['descripcion'] ?? null) ? trim((string) $datos['descripcion']) : null;

        if ($producto) {
            $producto->update([
                'nombre' => $datos['nombre'],
                'codigo' => $datos['codigo'],
                'categoria_id' => (int) $datos['categoriaId'],
                'descripcion' => $descripcion,
            ]);

            session()->flash('exito', 'Producto actualizado correctamente.');
            $this->cerrarModal();

            return;
        }

        $total = (int) $datos['stockTotal'];
        $enReparacion = (int) $datos['enReparacion'];
        $fueraServicio = (int) $datos['fueraServicio'];

        if (($enReparacion + $fueraServicio) > $total) {
            $this->addError('stockTotal', 'El stock total no puede ser menor que la suma de unidades en reparación y fuera de servicio.');

            return;
        }

        DB::transaction(function () use ($datos, $descripcion, $total, $enReparacion, $fueraServicio): void {
            $nuevo = Producto::create([
                'categoria_id' => (int) $datos['categoriaId'],
                'nombre' => $datos['nombre'],
                'codigo' => $datos['codigo'],
                'descripcion' => $descripcion,
                'stock_total' => $total,
                'en_reparacion' => $enReparacion,
                'fuera_servicio' => $fueraServicio,
            ]);

            app(StockService::class)->registrarAlta($nuevo, auth()->user());
        });

        session()->flash('exito', 'Producto creado correctamente.');
        $this->resetPage();
        $this->cerrarModal();
    }

    public function abrirAjuste(int $id): void
    {
        $producto = Producto::findOrFail($id);
        $this->authorize('ajustar', $producto);

        $this->resetValidation();
        $this->ajusteId = $producto->id;
        $this->ajusteTotal = (string) $producto->stock_total;
        $this->ajusteEnReparacion = (string) $producto->en_reparacion;
        $this->ajusteFueraServicio = (string) $producto->fuera_servicio;
        $this->ajusteMotivo = '';
    }

    public function cerrarAjuste(): void
    {
        $this->resetValidation();
        $this->reset('ajusteId', 'ajusteTotal', 'ajusteEnReparacion', 'ajusteFueraServicio', 'ajusteMotivo');
    }

    public function guardarAjuste(): void
    {
        if ($this->ajusteId === null) {
            return;
        }

        $producto = Producto::findOrFail($this->ajusteId);
        $this->authorize('ajustar', $producto);

        $this->ajusteMotivo = trim($this->ajusteMotivo);

        $datos = $this->validate([
            'ajusteTotal' => ['required', 'integer', 'min:0', 'max:100000'],
            'ajusteEnReparacion' => ['required', 'integer', 'min:0', 'max:100000'],
            'ajusteFueraServicio' => ['required', 'integer', 'min:0', 'max:100000'],
            'ajusteMotivo' => ['required', 'string', 'min:3', 'max:255'],
        ], [], [
            'ajusteTotal' => 'stock total',
            'ajusteEnReparacion' => 'unidades en reparación',
            'ajusteFueraServicio' => 'unidades fuera de servicio',
            'ajusteMotivo' => 'motivo',
        ]);

        $total = (int) $datos['ajusteTotal'];
        $enReparacion = (int) $datos['ajusteEnReparacion'];
        $fueraServicio = (int) $datos['ajusteFueraServicio'];

        if (($enReparacion + $fueraServicio) > $total) {
            $this->addError('ajusteTotal', 'El stock total no puede ser menor que la suma de unidades en reparación y fuera de servicio.');

            return;
        }

        try {
            app(StockService::class)->ajustar(
                $producto,
                $total,
                $enReparacion,
                $fueraServicio,
                $datos['ajusteMotivo'],
                auth()->user(),
            );
        } catch (ValidationException $e) {
            $mapa = [
                'total' => 'ajusteTotal',
                'en_reparacion' => 'ajusteEnReparacion',
                'fuera_servicio' => 'ajusteFueraServicio',
                'motivo' => 'ajusteMotivo',
            ];

            foreach ($e->errors() as $campo => $mensajes) {
                $this->addError($mapa[$campo] ?? 'ajusteTotal', $mensajes[0]);
            }

            return;
        }

        $this->cerrarAjuste();
        session()->flash('exito', 'Stock actualizado correctamente.');
    }

    public function pedirEliminar(int $id): void
    {
        $producto = Producto::findOrFail($id);
        $this->authorize('delete', $producto);

        if ($producto->movimientos()->exists()) {
            session()->flash('error', 'No se puede eliminar el producto porque tiene movimientos registrados. Podés dejarlo sin stock o fuera de servicio para conservar el historial.');

            return;
        }

        $this->resetValidation();
        $this->eliminarId = $producto->id;
        $this->eliminarNombre = $producto->nombre;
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

        $producto = Producto::findOrFail($this->eliminarId);
        $this->authorize('delete', $producto);

        if ($producto->movimientos()->exists()) {
            $this->cancelarEliminar();
            session()->flash('error', 'No se puede eliminar el producto porque tiene movimientos registrados.');

            return;
        }

        try {
            DB::transaction(function () use ($producto): void {
                $producto->delete();
            });
        } catch (QueryException) {
            $this->cancelarEliminar();
            session()->flash('error', 'No se puede eliminar el producto porque tiene registros asociados.');

            return;
        }

        $this->cancelarEliminar();
        $this->resetPage();
        session()->flash('exito', 'Producto eliminado correctamente.');
    }

    public function render()
    {
        $this->authorize('viewAny', Producto::class);

        $stock = app(StockService::class);
        $texto = trim($this->busqueda);
        $categorias = Categoria::query()->orderBy('nombre')->get();

        $filtroValido = ctype_digit($this->filtroCategoria)
            ? $categorias->firstWhere('id', (int) $this->filtroCategoria)?->id
            : null;

        $productos = Producto::query()
            ->with('categoria')
            ->when($texto !== '', function ($consulta) use ($texto): void {
                $consulta->where(function ($sub) use ($texto): void {
                    $sub->where('nombre', 'like', "%{$texto}%")
                        ->orWhere('codigo', 'like', "%{$texto}%")
                        ->orWhere('descripcion', 'like', "%{$texto}%");
                });
            })
            ->when($filtroValido !== null, fn ($consulta) => $consulta->where('categoria_id', $filtroValido))
            ->orderBy('nombre')
            ->paginate(8);

        $resumenes = $productos->getCollection()
            ->mapWithKeys(fn (Producto $producto) => [$producto->id => $stock->resumen($producto)])
            ->all();

        $totales = Producto::query()
            ->selectRaw('COALESCE(SUM(stock_total), 0) as total, COALESCE(SUM(en_reparacion), 0) as en_reparacion, COALESCE(SUM(fuera_servicio), 0) as fuera_servicio')
            ->first();

        $productoAjuste = $this->ajusteId !== null ? Producto::find($this->ajusteId) : null;
        $resumenAjuste = null;

        if ($this->ajusteId !== null) {
            if ($productoAjuste) {
                $resumenAjuste = $stock->resumen($productoAjuste);
            } else {
                $this->cerrarAjuste();
            }
        }

        $productoEdicion = $this->productoId !== null ? Producto::find($this->productoId) : null;
        $resumenEdicion = null;

        if ($this->productoId !== null) {
            if ($productoEdicion) {
                $resumenEdicion = $stock->resumen($productoEdicion);
            } else {
                $this->cerrarModal();
            }
        }

        return view('livewire.gestion-productos', [
            'productos' => $productos,
            'categorias' => $categorias,
            'resumenes' => $resumenes,
            'hayFiltros' => $texto !== '' || $filtroValido !== null,
            'estadisticas' => [
                'productos' => Producto::count(),
                'categorias' => $categorias->count(),
                'total' => (int) $totales->total,
                'en_reparacion' => (int) $totales->en_reparacion,
                'fuera_servicio' => (int) $totales->fuera_servicio,
                'disponible' => max(0, (int) $totales->total - (int) $totales->en_reparacion - (int) $totales->fuera_servicio),
            ],
            'productoAjuste' => $productoAjuste,
            'resumenAjuste' => $resumenAjuste,
            'productoEdicion' => $productoEdicion,
            'resumenEdicion' => $resumenEdicion,
        ]);
    }
}
