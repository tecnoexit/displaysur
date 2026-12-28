<?php

namespace App\Livewire;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\DisponibilidadService;
use App\Services\PedidoService;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class GestionPedidos extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $filtroEstado = '';

    public string $filtroDesde = '';

    public string $filtroHasta = '';

    public bool $modalAbierto = false;

    public ?int $pedidoId = null;

    public string $cliente = '';

    public string $evento = '';

    public string $lugar = '';

    public string $contacto = '';

    public string $notas = '';

    public string $fechaSalida = '';

    public string $fechaDevolucion = '';

    /** @var array<int, array{productoId: string, cantidad: string}> */
    public array $items = [];

    public int $siguienteFilaId = 1;

    public ?int $detalleId = null;

    public ?int $accionId = null;

    public string $accionTipo = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Pedido::class);
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroDesde(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroHasta(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda', 'filtroEstado', 'filtroDesde', 'filtroHasta');
        $this->resetPage();
    }

    public function abrirCrear(): void
    {
        $this->authorize('create', Pedido::class);

        $this->resetValidation();
        $this->pedidoId = null;
        $this->cliente = '';
        $this->evento = '';
        $this->lugar = '';
        $this->contacto = '';
        $this->notas = '';
        $this->fechaSalida = now()->addDay()->toDateString();
        $this->fechaDevolucion = now()->addDays(2)->toDateString();
        $this->items = [];
        $this->siguienteFilaId = 1;
        $this->agregarItem();
        $this->modalAbierto = true;
    }

    public function abrirEditar(int $id): void
    {
        $pedido = Pedido::with('items')->findOrFail($id);
        $this->authorize('update', $pedido);

        if (! $pedido->estado()->esEditable()) {
            session()->flash('error', 'Solo se pueden editar pedidos en borrador o confirmados.');

            return;
        }

        $this->resetValidation();
        $this->pedidoId = $pedido->id;
        $this->cliente = $pedido->cliente;
        $this->evento = $pedido->evento ?? '';
        $this->lugar = $pedido->lugar ?? '';
        $this->contacto = $pedido->contacto ?? '';
        $this->notas = $pedido->notas ?? '';
        $this->fechaSalida = $pedido->fecha_salida->toDateString();
        $this->fechaDevolucion = $pedido->fecha_devolucion->toDateString();
        $this->items = [];
        $this->siguienteFilaId = 1;

        foreach ($pedido->items->sortBy('id') as $item) {
            $filaId = $this->siguienteFilaId++;
            $this->items[$filaId] = [
                'productoId' => (string) $item->producto_id,
                'cantidad' => (string) $item->cantidad,
            ];
        }

        if ($this->items === []) {
            $this->agregarItem();
        }

        $this->modalAbierto = true;
    }

    public function agregarItem(): void
    {
        $filaId = $this->siguienteFilaId++;
        $this->items[$filaId] = ['productoId' => '', 'cantidad' => '1'];
    }

    public function quitarItem(int $filaId): void
    {
        unset($this->items[$filaId]);

        if ($this->items === []) {
            $this->agregarItem();
        }
    }

    public function cerrarModal(): void
    {
        $this->modalAbierto = false;
        $this->resetValidation();
        $this->reset(
            'pedidoId', 'cliente', 'evento', 'lugar', 'contacto', 'notas',
            'fechaSalida', 'fechaDevolucion', 'items', 'siguienteFilaId',
        );
    }

    public function guardar(): void
    {
        $esEdicion = $this->pedidoId !== null;
        $pedido = $esEdicion ? Pedido::findOrFail($this->pedidoId) : null;

        $this->authorize($esEdicion ? 'update' : 'create', $pedido ?? Pedido::class);

        $this->cliente = trim($this->cliente);
        $this->evento = trim($this->evento);
        $this->lugar = trim($this->lugar);
        $this->contacto = trim($this->contacto);
        $this->notas = trim($this->notas);

        $this->validate([
            'cliente' => ['required', 'string', 'max:160'],
            'evento' => ['nullable', 'string', 'max:160'],
            'lugar' => ['nullable', 'string', 'max:160'],
            'contacto' => ['nullable', 'string', 'max:160'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'fechaSalida' => ['required', 'date'],
            'fechaDevolucion' => ['required', 'date', 'after:fechaSalida'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productoId' => ['required', 'integer', Rule::exists('productos', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [], [
            'cliente' => 'cliente',
            'evento' => 'evento',
            'lugar' => 'lugar',
            'contacto' => 'contacto',
            'notas' => 'notas',
            'fechaSalida' => 'fecha de salida',
            'fechaDevolucion' => 'fecha de devolución',
            'items' => 'equipos',
            'items.*.productoId' => 'producto',
            'items.*.cantidad' => 'cantidad',
        ]);

        $datos = [
            'cliente' => $this->cliente,
            'evento' => $this->evento,
            'lugar' => $this->lugar,
            'contacto' => $this->contacto,
            'notas' => $this->notas,
            'fecha_salida' => $this->fechaSalida,
            'fecha_devolucion' => $this->fechaDevolucion,
            'items' => array_values($this->items),
        ];

        try {
            $servicio = app(PedidoService::class);

            if ($pedido !== null) {
                $servicio->actualizar($pedido, $datos);
            } else {
                $servicio->crear($datos, auth()->user());
            }
        } catch (ValidationException $e) {
            $mapa = [
                'fecha_salida' => 'fechaSalida',
                'fecha_devolucion' => 'fechaDevolucion',
            ];
            $filaIds = array_keys($this->items);

            foreach ($e->errors() as $campo => $mensajes) {
                if ($campo === 'estado') {
                    session()->flash('error', $mensajes[0]);

                    continue;
                }

                if (preg_match('/^items\.(\d+)\.(.+)$/', $campo, $partes)) {
                    $filaId = $filaIds[(int) $partes[1]] ?? (int) $partes[1];
                    $campo = "items.{$filaId}.{$partes[2]}";
                }

                $this->addError($mapa[$campo] ?? $campo, $mensajes[0]);
            }

            return;
        }

        session()->flash('exito', $esEdicion ? 'Pedido actualizado correctamente.' : 'Pedido creado correctamente.');
        $this->resetPage();
        $this->cerrarModal();
    }

    public function abrirDetalle(int $id): void
    {
        $pedido = Pedido::findOrFail($id);
        $this->authorize('view', $pedido);

        $this->detalleId = $pedido->id;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleId = null;
    }

    public function pedirAccion(int $id, string $tipo): void
    {
        $pedido = Pedido::findOrFail($id);
        $permiso = match ($tipo) {
            'confirmar' => 'confirmar',
            'cancelar' => 'cancelar',
            default => null,
        };

        if ($permiso !== null) {
            $this->authorize($permiso, $pedido);
        }

        $this->accionId = $pedido->id;
        $this->accionTipo = $tipo;
        $this->resetValidation();
    }

    public function cerrarAccion(): void
    {
        $this->accionId = null;
        $this->accionTipo = '';
    }

    public function ejecutarAccion(): void
    {
        if ($this->accionId === null) {
            return;
        }

        $pedido = Pedido::findOrFail($this->accionId);
        $servicio = app(PedidoService::class);

        try {
            $mensaje = match ($this->accionTipo) {
                'confirmar' => (function () use ($pedido, $servicio): string {
                    $this->authorize('confirmar', $pedido);
                    $servicio->confirmar($pedido);

                    return 'Pedido confirmado: las unidades quedaron reservadas.';
                })(),
                'cancelar' => (function () use ($pedido, $servicio): string {
                    $this->authorize('cancelar', $pedido);
                    $servicio->cancelar($pedido);

                    return 'Pedido cancelado correctamente.';
                })(),
                default => null,
            };
        } catch (ValidationException $e) {
            $this->cerrarAccion();
            session()->flash('error', collect($e->errors())->flatten()->first());

            return;
        }

        if ($mensaje !== null) {
            $this->cerrarAccion();
            session()->flash('exito', $mensaje);
        }
    }

    public function preparar(int $id): void
    {
        $pedido = Pedido::findOrFail($id);
        $this->authorize('preparar', $pedido);

        try {
            app(PedidoService::class)->preparar($pedido);
            session()->flash('exito', 'Pedido marcado como preparado.');
        } catch (ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first());
        }
    }

    public function despachar(int $id): void
    {
        $pedido = Pedido::findOrFail($id);
        $this->authorize('despachar', $pedido);

        try {
            app(PedidoService::class)->despachar($pedido);
            session()->flash('exito', 'Pedido despachado: los equipos quedaron en evento.');
        } catch (ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first());
        }
    }

    public function render()
    {
        $this->authorize('viewAny', Pedido::class);

        $texto = trim($this->busqueda);
        $estado = EstadoPedido::tryFrom($this->filtroEstado);
        $desde = $this->filtroDesde !== '' ? Carbon::parse($this->filtroDesde)->startOfDay() : null;
        $hasta = $this->filtroHasta !== '' ? Carbon::parse($this->filtroHasta)->startOfDay() : null;

        $pedidos = Pedido::query()
            ->withCount('items')
            ->when($texto !== '', function ($consulta) use ($texto): void {
                $consulta->where(function ($sub) use ($texto): void {
                    $sub->where('codigo', 'like', "%{$texto}%")
                        ->orWhere('cliente', 'like', "%{$texto}%")
                        ->orWhere('evento', 'like', "%{$texto}%")
                        ->orWhere('lugar', 'like', "%{$texto}%")
                        ->orWhere('contacto', 'like', "%{$texto}%");
                });
            })
            ->when($estado !== null, fn ($consulta) => $consulta->where('estado', $estado->value))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('fecha_salida', '>=', $desde->toDateString()))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('fecha_salida', '<=', $hasta->toDateString()))
            ->orderByDesc('fecha_salida')
            ->orderByDesc('id')
            ->paginate(10);

        $conteos = Pedido::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $estadisticas = [
            'total' => (int) $conteos->sum(),
            'borrador' => (int) ($conteos[EstadoPedido::Borrador->value] ?? 0),
            'confirmado' => (int) ($conteos[EstadoPedido::Confirmado->value] ?? 0),
            'preparado' => (int) ($conteos[EstadoPedido::Preparado->value] ?? 0),
            'en_evento' => (int) ($conteos[EstadoPedido::EnEvento->value] ?? 0),
            'cerrado' => (int) ($conteos[EstadoPedido::Cerrado->value] ?? 0),
            'cancelado' => (int) ($conteos[EstadoPedido::Cancelado->value] ?? 0),
        ];

        $productos = Producto::query()->with('categoria')->orderBy('nombre')->get();
        $disponibilidad = app(DisponibilidadService::class);
        $fechasValidas = $this->fechaSalida !== ''
            && $this->fechaDevolucion !== ''
            && Carbon::parse($this->fechaDevolucion)->gt(Carbon::parse($this->fechaSalida));

        $disponibilidades = [];

        if ($fechasValidas) {
            foreach ($this->items as $filaId => $fila) {
                $producto = $productos->firstWhere('id', (int) ($fila['productoId'] ?? 0));

                if ($producto !== null) {
                    $disponibilidades[$filaId] = $disponibilidad->detalleParaIntervalo(
                        $producto,
                        Carbon::parse($this->fechaSalida),
                        Carbon::parse($this->fechaDevolucion),
                        $this->pedidoId,
                    );
                }
            }
        }

        $detallePedido = $this->detalleId !== null
            ? Pedido::with(['items.producto.categoria', 'usuario'])->find($this->detalleId)
            : null;

        if ($this->detalleId !== null && $detallePedido === null) {
            $this->detalleId = null;
        }

        $pedidoAccion = $this->accionId !== null ? Pedido::find($this->accionId) : null;

        if ($this->accionId !== null && $pedidoAccion === null) {
            $this->cerrarAccion();
        }

        return view('livewire.gestion-pedidos', [
            'pedidos' => $pedidos,
            'estadisticas' => $estadisticas,
            'productos' => $productos,
            'disponibilidades' => $disponibilidades,
            'fechasValidas' => $fechasValidas,
            'detallePedido' => $detallePedido,
            'pedidoAccion' => $pedidoAccion,
            'hayFiltros' => $texto !== '' || $estado !== null || $desde !== null || $hasta !== null,
        ]);
    }
}
