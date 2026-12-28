<?php

namespace App\Livewire;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use App\Enums\TipoIncidencia;
use App\Models\Incidencia;
use App\Models\Pedido;
use App\Models\TrasladoDirecto;
use App\Services\DevolucionService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class GestionDevoluciones extends Component
{
    use WithPagination;

    public string $pestana = 'devoluciones';

    // Filtros del listado de devoluciones.
    public string $busqueda = '';

    public string $filtroEstado = '';

    // Filtros del listado de incidencias.
    public string $busquedaIncidencia = '';

    public string $filtroEstadoIncidencia = '';

    public string $filtroTipoIncidencia = '';

    // Modal de devolución.
    public bool $modalDevolucion = false;

    public ?int $pedidoDevolucionId = null;

    /** @var array<int, array{devuelta: string, danada: string, faltante: string, notas: string}> */
    public array $lineas = [];

    // Modal de traslado directo.
    public bool $modalTraslado = false;

    public ?int $pedidoOrigenId = null;

    public string $itemOrigenId = '';

    public string $trasladoDestinoId = '';

    public string $trasladoCantidad = '1';

    public string $trasladoNotas = '';

    public bool $confirmarMismoDia = false;

    // Modal de detalle.
    public ?int $detalleId = null;

    // Modal de resolución de incidencia.
    public ?int $incidenciaId = null;

    public string $resolucion = '';

    public string $resolucionNotas = '';

    public function mount(): void
    {
        $this->authorize('devoluciones.ver');

        if (request()->query('pestana') === 'incidencias' && auth()->user()?->can('viewAny', Incidencia::class)) {
            $this->pestana = 'incidencias';
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        if (! in_array($pestana, ['devoluciones', 'incidencias'], true)) {
            return;
        }

        $this->authorize('devoluciones.ver');

        if ($pestana === 'incidencias') {
            $this->authorize('viewAny', Incidencia::class);
        }

        $this->pestana = $pestana;
        $this->resetValidation();
        $this->detalleId = null;
        $this->resetPage();
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function updatingBusquedaIncidencia(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEstadoIncidencia(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroTipoIncidencia(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('busqueda', 'filtroEstado');
        $this->resetPage();
    }

    public function limpiarFiltrosIncidencias(): void
    {
        $this->reset('busquedaIncidencia', 'filtroEstadoIncidencia', 'filtroTipoIncidencia');
        $this->resetPage();
    }

    // ------------------------------------------------------------------
    // Devoluciones
    // ------------------------------------------------------------------

    public function abrirDevolucion(int $id): void
    {
        $pedido = Pedido::with('items.producto')->findOrFail($id);
        $this->authorize('registrarDevolucion', $pedido);

        $this->resetValidation();
        $this->detalleId = null;
        $this->modalTraslado = false;

        if ($pedido->estado !== EstadoPedido::EnEvento) {
            session()->flash('error', 'Solo se pueden registrar devoluciones de pedidos en evento.');

            return;
        }

        if ($pedido->pendienteDeDevolucion() === 0) {
            session()->flash('error', 'El pedido no tiene unidades pendientes de devolución.');

            return;
        }

        $this->pedidoDevolucionId = $pedido->id;
        $this->lineas = [];

        foreach ($pedido->items->sortBy('id') as $item) {
            if ($item->pendienteDeDevolucion() <= 0) {
                continue;
            }

            $this->lineas[$item->id] = [
                'devuelta' => '0',
                'danada' => '0',
                'faltante' => '0',
                'notas' => '',
            ];
        }

        $this->modalDevolucion = true;
    }

    public function cerrarDevolucion(): void
    {
        $this->modalDevolucion = false;
        $this->resetValidation();
        $this->reset('pedidoDevolucionId', 'lineas');
    }

    public function devolverTodo(): void
    {
        if ($this->pedidoDevolucionId === null) {
            return;
        }

        $pedido = Pedido::with('items')->find($this->pedidoDevolucionId);

        if ($pedido === null) {
            return;
        }

        foreach ($pedido->items as $item) {
            if (! isset($this->lineas[$item->id])) {
                continue;
            }

            $this->lineas[$item->id]['devuelta'] = (string) $item->pendienteDeDevolucion();
            $this->lineas[$item->id]['danada'] = '0';
            $this->lineas[$item->id]['faltante'] = '0';
        }
    }

    public function guardarDevolucion(): void
    {
        if ($this->pedidoDevolucionId === null) {
            return;
        }

        $pedido = Pedido::findOrFail($this->pedidoDevolucionId);
        $this->authorize('registrarDevolucion', $pedido);

        $this->validate([
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.devuelta' => ['required', 'integer', 'min:0', 'max:100000'],
            'lineas.*.danada' => ['required', 'integer', 'min:0', 'max:100000'],
            'lineas.*.faltante' => ['required', 'integer', 'min:0', 'max:100000'],
            'lineas.*.notas' => ['nullable', 'string', 'max:500'],
        ], [], [
            'lineas' => 'equipos a devolver',
            'lineas.*.devuelta' => 'unidades devueltas en buen estado',
            'lineas.*.danada' => 'unidades dañadas',
            'lineas.*.faltante' => 'unidades faltantes',
            'lineas.*.notas' => 'notas de la incidencia',
        ]);

        $lineas = [];

        foreach ($this->lineas as $itemId => $fila) {
            $notas = trim((string) ($fila['notas'] ?? ''));

            $lineas[(int) $itemId] = [
                'devuelta' => $fila['devuelta'],
                'danada' => $fila['danada'],
                'faltante' => $fila['faltante'],
                'notas' => $notas === '' ? null : $notas,
            ];
        }

        try {
            app(DevolucionService::class)->registrarDevolucion($pedido, $lineas, auth()->user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $campo => $mensajes) {
                $this->addError($campo, $mensajes[0]);
            }

            return;
        }

        $cerrado = $pedido->refresh()->estado === EstadoPedido::Cerrado;

        session()->flash(
            'exito',
            $cerrado
                ? 'Devolución registrada: el pedido quedó cerrado.'
                : 'Devolución parcial registrada correctamente.',
        );

        $this->cerrarDevolucion();
        $this->resetPage();
        $this->pestana = 'devoluciones';
    }

    // ------------------------------------------------------------------
    // Traslados directos
    // ------------------------------------------------------------------

    public function abrirTraslado(int $id): void
    {
        $pedido = Pedido::with('items.producto')->findOrFail($id);
        $this->authorize('registrarTraslado', $pedido);

        $this->resetValidation();
        $this->detalleId = null;
        $this->modalDevolucion = false;

        if ($pedido->estado !== EstadoPedido::EnEvento || $pedido->pendienteDeDevolucion() === 0) {
            session()->flash('error', 'Solo se pueden trasladar equipos de pedidos en evento con unidades pendientes.');

            return;
        }

        $primero = $pedido->items
            ->filter(fn ($item) => $item->pendienteDeDevolucion() > 0)
            ->sortBy('id')
            ->first();

        $this->pedidoOrigenId = $pedido->id;
        $this->itemOrigenId = $primero !== null ? (string) $primero->id : '';
        $this->trasladoDestinoId = '';
        $this->trasladoCantidad = '1';
        $this->trasladoNotas = '';
        $this->confirmarMismoDia = false;
        $this->modalTraslado = true;
    }

    public function cerrarTraslado(): void
    {
        $this->modalTraslado = false;
        $this->resetValidation();
        $this->reset('pedidoOrigenId', 'itemOrigenId', 'trasladoDestinoId', 'trasladoCantidad', 'trasladoNotas', 'confirmarMismoDia');
    }

    public function updatedItemOrigenId(): void
    {
        $this->trasladoDestinoId = '';
        $this->confirmarMismoDia = false;
        $this->resetValidation();
    }

    public function updatedTrasladoDestinoId(): void
    {
        $this->confirmarMismoDia = false;
        $this->resetValidation();
    }

    public function guardarTraslado(): void
    {
        if ($this->pedidoOrigenId === null) {
            return;
        }

        $origen = Pedido::findOrFail($this->pedidoOrigenId);
        $this->authorize('registrarTraslado', $origen);

        $this->validate([
            'itemOrigenId' => ['required', 'integer'],
            'trasladoDestinoId' => ['required', 'integer', Rule::exists('pedidos', 'id')],
            'trasladoCantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'trasladoNotas' => ['nullable', 'string', 'max:500'],
        ], [], [
            'itemOrigenId' => 'equipo del pedido origen',
            'trasladoDestinoId' => 'pedido destino',
            'trasladoCantidad' => 'cantidad a trasladar',
            'trasladoNotas' => 'notas',
            'confirmarMismoDia' => 'confirmación del traslado el mismo día',
        ]);

        $destino = Pedido::find((int) $this->trasladoDestinoId);

        if ($destino === null) {
            $this->addError('trasladoDestinoId', 'Elegí el pedido destino.');

            return;
        }

        $notas = trim($this->trasladoNotas);

        try {
            app(DevolucionService::class)->registrarTraslado(
                $origen,
                (int) $this->itemOrigenId,
                $destino,
                (int) $this->trasladoCantidad,
                $this->confirmarMismoDia,
                auth()->user(),
                $notas === '' ? null : $notas,
            );
        } catch (ValidationException $e) {
            $mapa = [
                'itemOrigen' => 'itemOrigenId',
                'destino' => 'trasladoDestinoId',
                'cantidad' => 'trasladoCantidad',
                'confirmacion' => 'confirmarMismoDia',
                'origen' => 'estado',
                'notas' => 'trasladoNotas',
            ];

            foreach ($e->errors() as $campo => $mensajes) {
                $this->addError($mapa[$campo] ?? $campo, $mensajes[0]);
            }

            return;
        }

        $origen->refresh();

        session()->flash(
            'exito',
            $origen->estado === EstadoPedido::Cerrado
                ? 'Traslado directo registrado: el pedido origen quedó cerrado.'
                : 'Traslado directo registrado correctamente.',
        );

        $this->cerrarTraslado();
        $this->resetPage();
        $this->pestana = 'devoluciones';
    }

    // ------------------------------------------------------------------
    // Detalle del pedido
    // ------------------------------------------------------------------

    public function abrirDetalle(int $id): void
    {
        $pedido = Pedido::findOrFail($id);
        $this->authorize('view', $pedido);

        $this->resetValidation();
        $this->detalleId = $pedido->id;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleId = null;
    }

    // ------------------------------------------------------------------
    // Incidencias
    // ------------------------------------------------------------------

    public function abrirResolucion(int $id): void
    {
        $incidencia = Incidencia::findOrFail($id);
        $this->authorize('resolver', $incidencia);

        $this->resetValidation();

        if (! $incidencia->esPendiente()) {
            session()->flash('error', 'La incidencia ya fue resuelta.');

            return;
        }

        $this->incidenciaId = $incidencia->id;
        $this->resolucion = '';
        $this->resolucionNotas = '';
    }

    public function cerrarResolucion(): void
    {
        $this->resetValidation();
        $this->reset('incidenciaId', 'resolucion', 'resolucionNotas');
    }

    public function guardarResolucion(): void
    {
        if ($this->incidenciaId === null) {
            return;
        }

        $incidencia = Incidencia::findOrFail($this->incidenciaId);
        $this->authorize('resolver', $incidencia);

        $this->validate([
            'resolucion' => ['required', Rule::in(array_map(fn (EstadoIncidencia $estado) => $estado->value, EstadoIncidencia::resoluciones()))],
            'resolucionNotas' => ['nullable', 'string', 'max:500'],
        ], [], [
            'resolucion' => 'resolución',
            'resolucionNotas' => 'notas de resolución',
        ]);

        $notas = trim($this->resolucionNotas);

        try {
            $resuelta = app(DevolucionService::class)->resolverIncidencia(
                $incidencia,
                $this->resolucion,
                $notas === '' ? null : $notas,
                auth()->user(),
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $campo => $mensajes) {
                $this->addError($campo, $mensajes[0]);
            }

            return;
        }

        $mensaje = match ($resuelta->estado) {
            EstadoIncidencia::Reingreso => 'Incidencia resuelta: la unidad reingresó al stock.',
            EstadoIncidencia::Baja => 'Incidencia resuelta: la unidad quedó dada de baja.',
            default => 'Incidencia resuelta.',
        };

        session()->flash('exito', $mensaje);

        $this->cerrarResolucion();
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('devoluciones.ver');

        $usuario = auth()->user();
        $puedeIncidencias = $usuario->can('viewAny', Incidencia::class);
        $servicio = app(DevolucionService::class);

        // Estadísticas generales.
        $enEvento = Pedido::with('items')->where('estado', EstadoPedido::EnEvento)->get();

        $estadisticas = [
            'en_evento' => $enEvento->count(),
            'pendientes' => $enEvento->sum(fn (Pedido $pedido) => $pedido->pendienteDeDevolucion()),
            'cerrados' => Pedido::where('estado', EstadoPedido::Cerrado)->count(),
            'incidencias_pendientes' => Incidencia::where('estado', EstadoIncidencia::Pendiente->value)->count(),
            'incidencias_resueltas' => Incidencia::where('estado', '!=', EstadoIncidencia::Pendiente->value)->count(),
            'traslados' => TrasladoDirecto::count(),
        ];

        // Listado de devoluciones (pedidos en evento y cerrados).
        $texto = trim($this->busqueda);
        $estadoFiltro = in_array($this->filtroEstado, [EstadoPedido::EnEvento->value, EstadoPedido::Cerrado->value], true)
            ? EstadoPedido::from($this->filtroEstado)
            : null;

        $pedidos = Pedido::query()
            ->with(['items.producto', 'incidencias', 'usuario'])
            ->whereIn('estado', $estadoFiltro !== null
                ? [$estadoFiltro->value]
                : [EstadoPedido::EnEvento->value, EstadoPedido::Cerrado->value])
            ->when($texto !== '', function ($consulta) use ($texto): void {
                $consulta->where(function ($sub) use ($texto): void {
                    $sub->where('codigo', 'like', "%{$texto}%")
                        ->orWhere('cliente', 'like', "%{$texto}%")
                        ->orWhere('evento', 'like', "%{$texto}%")
                        ->orWhere('lugar', 'like', "%{$texto}%");
                });
            })
            ->orderByRaw('CASE WHEN estado = ? THEN 0 ELSE 1 END', [EstadoPedido::EnEvento->value])
            ->orderByDesc('fecha_devolucion')
            ->orderByDesc('id')
            ->paginate(8);

        // Listado de incidencias.
        $incidencias = collect();

        if ($puedeIncidencias) {
            $textoIncidencia = trim($this->busquedaIncidencia);
            $estadoIncidencia = EstadoIncidencia::tryFrom($this->filtroEstadoIncidencia);
            $tipoIncidencia = TipoIncidencia::tryFrom($this->filtroTipoIncidencia);

            $incidencias = Incidencia::query()
                ->with(['producto', 'pedido', 'usuario', 'resueltoPor'])
                ->when($textoIncidencia !== '', function ($consulta) use ($textoIncidencia): void {
                    $consulta->where(function ($sub) use ($textoIncidencia): void {
                        $sub->whereHas('producto', function ($producto) use ($textoIncidencia): void {
                            $producto->where('nombre', 'like', "%{$textoIncidencia}%")
                                ->orWhere('codigo', 'like', "%{$textoIncidencia}%");
                        })->orWhereHas('pedido', function ($pedido) use ($textoIncidencia): void {
                            $pedido->where('codigo', 'like', "%{$textoIncidencia}%")
                                ->orWhere('cliente', 'like', "%{$textoIncidencia}%")
                                ->orWhere('evento', 'like', "%{$textoIncidencia}%");
                        });
                    });
                })
                ->when($estadoIncidencia !== null, fn ($consulta) => $consulta->where('estado', $estadoIncidencia->value))
                ->when($tipoIncidencia !== null, fn ($consulta) => $consulta->where('tipo', $tipoIncidencia->value))
                ->orderByRaw('CASE WHEN estado = ? THEN 0 ELSE 1 END', [EstadoIncidencia::Pendiente->value])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10);
        }

        // Datos del modal de devolución.
        $pedidoDevolucion = $this->pedidoDevolucionId !== null
            ? Pedido::with('items.producto')->find($this->pedidoDevolucionId)
            : null;

        if ($this->pedidoDevolucionId !== null && $pedidoDevolucion === null) {
            $this->cerrarDevolucion();
        }

        // Datos del modal de traslado.
        $pedidoTraslado = $this->pedidoOrigenId !== null
            ? Pedido::with('items.producto')->find($this->pedidoOrigenId)
            : null;

        if ($this->pedidoOrigenId !== null && $pedidoTraslado === null) {
            $this->cerrarTraslado();
        }

        $itemsOrigenTraslado = collect();
        $itemOrigenSeleccionado = null;
        $destinosTraslado = collect();
        $destinoSeleccionado = null;
        $mismoDiaTraslado = false;
        $necesidadDestino = 0;

        if ($pedidoTraslado !== null) {
            $itemsOrigenTraslado = $pedidoTraslado->items
                ->filter(fn ($item) => $item->pendienteDeDevolucion() > 0)
                ->sortBy('id')
                ->values();

            $itemOrigenSeleccionado = $itemsOrigenTraslado->firstWhere('id', (int) $this->itemOrigenId);

            if ($itemOrigenSeleccionado !== null) {
                $destinosTraslado = Pedido::query()
                    ->with(['items' => fn ($consulta) => $consulta->where('producto_id', $itemOrigenSeleccionado->producto_id)])
                    ->whereIn('estado', [EstadoPedido::Confirmado->value, EstadoPedido::Preparado->value])
                    ->where('id', '!=', $pedidoTraslado->id)
                    ->whereHas('items', function ($consulta) use ($itemOrigenSeleccionado): void {
                        $consulta->where('producto_id', $itemOrigenSeleccionado->producto_id)
                            ->whereColumn('cantidad', '>', 'cantidad_trasladada');
                    })
                    ->orderBy('fecha_salida')
                    ->orderBy('id')
                    ->get();

                $destinoSeleccionado = $destinosTraslado->firstWhere('id', (int) $this->trasladoDestinoId);

                if ($destinoSeleccionado !== null) {
                    $mismoDiaTraslado = $servicio->esMismoDia($pedidoTraslado, $destinoSeleccionado);
                    $necesidadDestino = $destinoSeleccionado->items->first()?->necesidadDesdeDeposito() ?? 0;
                }
            }
        }

        // Datos del modal de detalle.
        $detallePedido = $this->detalleId !== null
            ? Pedido::with([
                'items.producto.categoria',
                'usuario',
                'incidencias.producto',
                'incidencias.usuario',
                'incidencias.resueltoPor',
                'trasladosEnviados.producto',
                'trasladosEnviados.pedidoDestino',
                'trasladosRecibidos.producto',
                'trasladosRecibidos.pedidoOrigen',
            ])->find($this->detalleId)
            : null;

        if ($this->detalleId !== null && $detallePedido === null) {
            $this->detalleId = null;
        }

        // Datos del modal de resolución de incidencia.
        $incidenciaResolucion = $this->incidenciaId !== null
            ? Incidencia::with(['producto', 'pedido', 'usuario'])->find($this->incidenciaId)
            : null;

        if ($this->incidenciaId !== null && ($incidenciaResolucion === null || ! $incidenciaResolucion->esPendiente())) {
            $this->cerrarResolucion();
            $incidenciaResolucion = null;
        }

        return view('livewire.gestion-devoluciones', [
            'pestana' => $this->pestana,
            'puedeIncidencias' => $puedeIncidencias,
            'estadisticas' => $estadisticas,
            'pedidos' => $pedidos,
            'incidencias' => $incidencias,
            'hayFiltros' => $texto !== '' || $estadoFiltro !== null,
            'hayFiltrosIncidencias' => $this->busquedaIncidencia !== ''
                || EstadoIncidencia::tryFrom($this->filtroEstadoIncidencia) !== null
                || TipoIncidencia::tryFrom($this->filtroTipoIncidencia) !== null,
            'pedidoDevolucion' => $pedidoDevolucion,
            'pedidoTraslado' => $pedidoTraslado,
            'itemsOrigenTraslado' => $itemsOrigenTraslado,
            'itemOrigenSeleccionado' => $itemOrigenSeleccionado,
            'destinosTraslado' => $destinosTraslado,
            'destinoSeleccionado' => $destinoSeleccionado,
            'mismoDiaTraslado' => $mismoDiaTraslado,
            'necesidadDestino' => $necesidadDestino,
            'detallePedido' => $detallePedido,
            'incidenciaResolucion' => $incidenciaResolucion,
        ]);
    }
}
