<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PedidoService
{
    public function __construct(
        private readonly DisponibilidadService $disponibilidad,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos, User $usuario): Pedido
    {
        return $this->guardar(null, $datos, $usuario);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Pedido $pedido, array $datos): Pedido
    {
        return $this->guardar($pedido, $datos, $pedido->usuario ?? auth()->user());
    }

    /**
     * Crea o actualiza un pedido verificando disponibilidad bajo bloqueo de filas.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException
     */
    protected function guardar(?Pedido $pedido, array $datos, ?User $usuario): Pedido
    {
        if ($pedido !== null && ! $pedido->estado()->esEditable()) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden editar pedidos en borrador o confirmados.',
            ]);
        }

        $datos = $this->validarDatos($datos);
        $desde = Carbon::parse($datos['fecha_salida'])->startOfDay();
        $hasta = Carbon::parse($datos['fecha_devolucion'])->startOfDay();
        $items = array_values($datos['items']);

        return DB::transaction(function () use ($pedido, $datos, $desde, $hasta, $items, $usuario): Pedido {
            $productos = $this->bloquearProductos($items);
            $this->validarDisponibilidad($items, $productos, $desde, $hasta, $pedido?->id);

            if ($pedido !== null) {
                $this->validarItemsConTraslado($pedido, $items);
            }

            $atributos = [
                'cliente' => $datos['cliente'],
                'evento' => $datos['evento'] ?? null,
                'lugar' => $datos['lugar'] ?? null,
                'contacto' => $datos['contacto'] ?? null,
                'notas' => $datos['notas'] ?? null,
                'fecha_salida' => $desde->toDateString(),
                'fecha_devolucion' => $hasta->toDateString(),
            ];

            if ($pedido === null) {
                $pedido = Pedido::create($atributos + [
                    'codigo' => $this->siguienteCodigo(),
                    'estado' => EstadoPedido::Borrador,
                    'user_id' => $usuario?->id,
                ]);
            } else {
                $pedido->update($atributos);
            }

            $mantener = [];

            foreach ($items as $fila) {
                $productoId = (int) $fila['productoId'];
                $mantener[] = $productoId;

                $pedido->items()->updateOrCreate(
                    ['producto_id' => $productoId],
                    ['cantidad' => (int) $fila['cantidad']],
                );
            }

            $pedido->items()->whereNotIn('producto_id', $mantener)->delete();

            return $pedido->load('items.producto')->refresh();
        });
    }

    /**
     * Confirma un borrador revalidando la disponibilidad con bloqueo de filas.
     *
     * @throws ValidationException
     */
    public function confirmar(Pedido $pedido): Pedido
    {
        if ($pedido->estado() !== EstadoPedido::Borrador) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden confirmar pedidos que estén en borrador.',
            ]);
        }

        return DB::transaction(function () use ($pedido): Pedido {
            $items = $pedido->items()->orderBy('id')->get()
                ->map(fn ($item): array => ['productoId' => $item->producto_id, 'cantidad' => $item->cantidad])
                ->all();

            if ($items === []) {
                throw ValidationException::withMessages([
                    'items' => 'El pedido no tiene equipos para confirmar.',
                ]);
            }

            $productos = $this->bloquearProductos($items);
            $this->validarDisponibilidad(
                $items,
                $productos,
                $pedido->fecha_salida->copy()->startOfDay(),
                $pedido->fecha_devolucion->copy()->startOfDay(),
                $pedido->id,
            );

            $pedido->update(['estado' => EstadoPedido::Confirmado]);

            return $pedido->refresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function cancelar(Pedido $pedido): Pedido
    {
        if (! $pedido->estado()->esCancelable()) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden cancelar pedidos en borrador o confirmados.',
            ]);
        }

        if ($pedido->items()->where('cantidad_trasladada', '>', 0)->exists()) {
            throw ValidationException::withMessages([
                'estado' => 'No se puede cancelar un pedido que recibió equipos por traslado directo.',
            ]);
        }

        $pedido->update(['estado' => EstadoPedido::Cancelado]);

        return $pedido->refresh();
    }

    /**
     * @throws ValidationException
     */
    public function preparar(Pedido $pedido): Pedido
    {
        if ($pedido->estado() !== EstadoPedido::Confirmado) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden preparar pedidos confirmados.',
            ]);
        }

        $pedido->update(['estado' => EstadoPedido::Preparado]);

        return $pedido->refresh();
    }

    /**
     * @throws ValidationException
     */
    public function despachar(Pedido $pedido): Pedido
    {
        if ($pedido->estado() !== EstadoPedido::Preparado) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden despachar pedidos preparados.',
            ]);
        }

        $pedido->update(['estado' => EstadoPedido::EnEvento]);

        return $pedido->refresh();
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function validarDatos(array $datos): array
    {
        $validados = Validator::make($datos, [
            'cliente' => ['required', 'string', 'max:160'],
            'evento' => ['nullable', 'string', 'max:160'],
            'lugar' => ['nullable', 'string', 'max:160'],
            'contacto' => ['nullable', 'string', 'max:160'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'fecha_salida' => ['required', 'date'],
            'fecha_devolucion' => ['required', 'date', 'after:fecha_salida'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productoId' => ['required', 'integer', Rule::exists('productos', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [], [
            'cliente' => 'cliente',
            'evento' => 'evento',
            'lugar' => 'lugar',
            'contacto' => 'contacto',
            'notas' => 'notas',
            'fecha_salida' => 'fecha de salida',
            'fecha_devolucion' => 'fecha de devolución',
            'items' => 'equipos',
            'items.*.productoId' => 'producto',
            'items.*.cantidad' => 'cantidad',
        ])->validate();

        $validados['cliente'] = trim((string) $validados['cliente']);
        $validados['evento'] = filled($validados['evento'] ?? null) ? trim((string) $validados['evento']) : null;
        $validados['lugar'] = filled($validados['lugar'] ?? null) ? trim((string) $validados['lugar']) : null;
        $validados['contacto'] = filled($validados['contacto'] ?? null) ? trim((string) $validados['contacto']) : null;
        $validados['notas'] = filled($validados['notas'] ?? null) ? trim((string) $validados['notas']) : null;

        $vistos = [];
        $duplicados = [];

        foreach ($validados['items'] as $indice => $fila) {
            $productoId = (int) $fila['productoId'];

            if (isset($vistos[$productoId])) {
                $duplicados["items.{$indice}.productoId"] = 'Ese equipo ya está en el pedido. Unificá las cantidades en una sola fila.';
            }

            $vistos[$productoId] = true;
        }

        if ($duplicados !== []) {
            throw ValidationException::withMessages($duplicados);
        }

        return $validados;
    }

    /**
     * Bloquea las filas de productos afectadas en orden ascendente por ID.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, Producto>
     *
     * @throws ValidationException
     */
    protected function bloquearProductos(array $items): Collection
    {
        $ids = collect($items)
            ->map(fn (array $fila): int => (int) $fila['productoId'])
            ->unique()
            ->sort()
            ->values()
            ->all();

        $productos = Producto::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($productos->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'items' => 'Alguno de los equipos seleccionados ya no existe.',
            ]);
        }

        return $productos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  Collection<int, Producto>  $productos
     *
     * @throws ValidationException
     */
    protected function validarDisponibilidad(
        array $items,
        Collection $productos,
        Carbon $desde,
        Carbon $hasta,
        ?int $excluirPedidoId = null,
    ): void {
        $errores = [];

        foreach ($items as $indice => $fila) {
            $producto = $productos[(int) $fila['productoId']];
            $disponible = $this->disponibilidad->disponibleParaIntervalo(
                $producto,
                $desde,
                $hasta,
                $excluirPedidoId,
            );
            $cantidad = (int) $fila['cantidad'];

            if ($cantidad > $disponible) {
                $errores["items.{$indice}.cantidad"] = "No hay suficientes unidades disponibles de {$producto->nombre} para esas fechas. Disponible: {$disponible}.";
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * No permite quitar ni reducir por debajo de lo recibido los equipos que
     * llegaron al pedido por un traslado directo.
     *
     * @param  array<int, array<string, mixed>>  $items
     *
     * @throws ValidationException
     */
    protected function validarItemsConTraslado(Pedido $pedido, array $items): void
    {
        $conTraslado = $pedido->items()
            ->where('cantidad_trasladada', '>', 0)
            ->with('producto')
            ->get();

        if ($conTraslado->isEmpty()) {
            return;
        }

        $errores = [];
        $nuevos = [];

        foreach ($items as $indice => $fila) {
            $productoId = (int) $fila['productoId'];
            $nuevos[$productoId] = true;
            $existente = $conTraslado->firstWhere('producto_id', $productoId);

            if ($existente === null) {
                continue;
            }

            if ((int) $fila['cantidad'] < $existente->cantidad_trasladada) {
                $nombre = $existente->producto?->nombre ?? 'ese equipo';
                $errores["items.{$indice}.cantidad"] = "La cantidad de {$nombre} no puede ser menor que las {$existente->cantidad_trasladada} unidades recibidas por traslado directo.";
            }
        }

        foreach ($conTraslado as $existente) {
            if (! isset($nuevos[(int) $existente->producto_id])) {
                $nombre = $existente->producto?->nombre ?? 'ese equipo';
                $errores['items'] ??= "No podés quitar {$nombre}: tiene {$existente->cantidad_trasladada} ".($existente->cantidad_trasladada === 1 ? 'unidad recibida' : 'unidades recibidas').' por traslado directo.';
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    protected function siguienteCodigo(): string
    {
        $prefijo = 'PED-'.now()->year.'-';
        $ultimo = Pedido::query()
            ->where('codigo', 'like', "{$prefijo}%")
            ->orderByDesc('codigo')
            ->lockForUpdate()
            ->value('codigo');

        $numero = $ultimo !== null ? ((int) substr($ultimo, strlen($prefijo)) + 1) : 1;

        return $prefijo.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }
}
