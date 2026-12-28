<?php

namespace App\Services;

use App\Enums\EstadoIncidencia;
use App\Enums\EstadoPedido;
use App\Enums\TipoIncidencia;
use App\Enums\TipoMovimiento;
use App\Models\Incidencia;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\TrasladoDirecto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Devoluciones (parciales y totales), traslados directos entre pedidos e
 * incidencias por equipos dañados o faltantes.
 *
 * Reglas de stock:
 * - Devuelta en buen estado: vuelve al depósito; no cambia T, Q ni F.
 * - Dañada: pasa a en_reparacion (Q + n) y genera una incidencia de daño.
 * - Faltante: sale del stock total (T − n) y genera una incidencia de faltante.
 * - Resolución de dañada: reingreso → Q − n; baja → T − n y Q − n.
 * - Resolución de faltante: reingreso → T + n; baja → sin cambio (ya se descontó).
 * - Traslado directo: no toca el stock; mueve unidades de un pedido en evento
 *   a un pedido confirmado o preparado.
 */
class DevolucionService
{
    /**
     * Registra una devolución parcial o total de un pedido en evento.
     *
     * @param  array<int|string, array{devuelta?: mixed, danada?: mixed, faltante?: mixed, notas?: ?string}>  $lineas
     *
     * @throws ValidationException
     */
    public function registrarDevolucion(Pedido $pedido, array $lineas, User $usuario, ?string $notas = null): Pedido
    {
        if ($pedido->estado() !== EstadoPedido::EnEvento) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden registrar devoluciones de pedidos en evento.',
            ]);
        }

        $notasGenerales = $this->textoONulo($notas);

        if ($notasGenerales !== null && mb_strlen($notasGenerales) > 500) {
            throw ValidationException::withMessages([
                'notas' => 'Las notas no pueden superar los 500 caracteres.',
            ]);
        }

        $normalizadas = $this->normalizarLineas($lineas, $notasGenerales);

        if ($normalizadas === []) {
            throw ValidationException::withMessages([
                'lineas' => 'Registrá al menos una unidad devuelta, dañada o faltante.',
            ]);
        }

        $productoIds = $pedido->items()->pluck('producto_id')->unique()->sort()->values()->all();

        return DB::transaction(function () use ($pedido, $normalizadas, $usuario, $productoIds): Pedido {
            // Bloqueo de productos en orden ascendente por ID (evita deadlocks con PedidoService).
            $productos = Producto::query()
                ->whereIn('id', $productoIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $pedidoBloqueado = Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();

            $items = PedidoItem::query()
                ->where('pedido_id', $pedidoBloqueado->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($pedidoBloqueado->estado !== EstadoPedido::EnEvento) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se pueden registrar devoluciones de pedidos en evento.',
                ]);
            }

            $errores = [];

            foreach ($normalizadas as $itemId => $fila) {
                $item = $items->get($itemId);

                if ($item === null) {
                    $errores['lineas'] = 'Uno de los equipos informados no pertenece al pedido seleccionado.';

                    continue;
                }

                $total = $fila['devuelta'] + $fila['danada'] + $fila['faltante'];
                $pendiente = $item->pendienteDeDevolucion();

                if ($total > $pendiente) {
                    $nombre = $productos->get($item->producto_id)?->nombre ?? 'ese equipo';
                    $errores["lineas.{$itemId}"] = "Las unidades informadas de {$nombre} superan las pendientes de devolución ({$pendiente}).";
                }
            }

            if ($errores !== []) {
                throw ValidationException::withMessages($errores);
            }

            $danadasPorProducto = [];
            $faltantesPorProducto = [];
            $itemRepresentativo = [];

            foreach ($normalizadas as $itemId => $fila) {
                $item = $items->get($itemId);
                $productoId = $item->producto_id;

                $danadasPorProducto[$productoId] = ($danadasPorProducto[$productoId] ?? 0) + $fila['danada'];
                $faltantesPorProducto[$productoId] = ($faltantesPorProducto[$productoId] ?? 0) + $fila['faltante'];
                $itemRepresentativo[$productoId] ??= $itemId;
            }

            // Verifica que el stock soporte las unidades dañadas (van a reparación) y faltantes (salen del total).
            foreach ($productos as $productoId => $producto) {
                $danadas = $danadasPorProducto[$productoId] ?? 0;
                $faltantes = $faltantesPorProducto[$productoId] ?? 0;

                if ($danadas + $faltantes === 0) {
                    continue;
                }

                $nuevoTotal = (int) $producto->stock_total - $faltantes;
                $nuevoEnReparacion = (int) $producto->en_reparacion + $danadas;

                if ($nuevoTotal < 0 || $nuevoTotal < $nuevoEnReparacion + (int) $producto->fuera_servicio) {
                    $errores['lineas.'.$itemRepresentativo[$productoId]] = "No hay stock suficiente de {$producto->nombre} para registrar las unidades dañadas o faltantes. Revisá el stock del producto.";
                }
            }

            if ($errores !== []) {
                throw ValidationException::withMessages($errores);
            }

            foreach ($normalizadas as $itemId => $fila) {
                $item = $items->get($itemId);

                $item->cantidad_devuelta += $fila['devuelta'];
                $item->cantidad_danada += $fila['danada'];
                $item->cantidad_faltante += $fila['faltante'];
                $item->save();

                if ($fila['danada'] > 0) {
                    Incidencia::create([
                        'pedido_id' => $pedidoBloqueado->getKey(),
                        'pedido_item_id' => $item->getKey(),
                        'producto_id' => $item->producto_id,
                        'tipo' => TipoIncidencia::Danado,
                        'cantidad' => $fila['danada'],
                        'estado' => EstadoIncidencia::Pendiente,
                        'notas' => $fila['notas'],
                        'user_id' => $usuario->getKey(),
                    ]);
                }

                if ($fila['faltante'] > 0) {
                    Incidencia::create([
                        'pedido_id' => $pedidoBloqueado->getKey(),
                        'pedido_item_id' => $item->getKey(),
                        'producto_id' => $item->producto_id,
                        'tipo' => TipoIncidencia::Faltante,
                        'cantidad' => $fila['faltante'],
                        'estado' => EstadoIncidencia::Pendiente,
                        'notas' => $fila['notas'],
                        'user_id' => $usuario->getKey(),
                    ]);
                }
            }

            foreach ($productos as $productoId => $producto) {
                $danadas = $danadasPorProducto[$productoId] ?? 0;
                $faltantes = $faltantesPorProducto[$productoId] ?? 0;

                if ($danadas + $faltantes === 0) {
                    continue;
                }

                $totalAnterior = (int) $producto->stock_total;
                $reparacionAnterior = (int) $producto->en_reparacion;
                $fueraAnterior = (int) $producto->fuera_servicio;

                $producto->stock_total = $totalAnterior - $faltantes;
                $producto->en_reparacion = $reparacionAnterior + $danadas;
                $producto->save();

                $detalle = [];

                if ($danadas > 0) {
                    $detalle[] = $danadas.' '.($danadas === 1 ? 'dañada (a reparación)' : 'dañadas (a reparación)');
                }

                if ($faltantes > 0) {
                    $detalle[] = $faltantes.' '.($faltantes === 1 ? 'faltante (descontada del stock)' : 'faltantes (descontadas del stock)');
                }

                $producto->movimientos()->create([
                    'user_id' => $usuario->getKey(),
                    'tipo' => TipoMovimiento::Incidencia,
                    'motivo' => "Devolución de {$pedidoBloqueado->codigo}: ".implode(' y ', $detalle),
                    'stock_total_anterior' => $totalAnterior,
                    'stock_total_nuevo' => $producto->stock_total,
                    'en_reparacion_anterior' => $reparacionAnterior,
                    'en_reparacion_nuevo' => $producto->en_reparacion,
                    'fuera_servicio_anterior' => $fueraAnterior,
                    'fuera_servicio_nuevo' => $fueraAnterior,
                ]);
            }

            // El pedido se cierra automáticamente cuando no quedan unidades pendientes de devolución.
            $pendiente = $items->sum(fn (PedidoItem $item) => $item->pendienteDeDevolucion());

            if ($pendiente === 0) {
                $pedidoBloqueado->estado = EstadoPedido::Cerrado;
                $pedidoBloqueado->save();
            }

            return $pedidoBloqueado->fresh([
                'items.producto.categoria',
                'trasladosEnviados.producto',
                'trasladosEnviados.pedidoDestino',
                'trasladosRecibidos.producto',
                'trasladosRecibidos.pedidoOrigen',
                'incidencias.producto',
            ]);
        });
    }

    /**
     * Registra un traslado directo de equipos de un pedido en evento a un pedido
     * confirmado o preparado, sin que los equipos pasen por el depósito.
     *
     * @throws ValidationException
     */
    public function registrarTraslado(
        Pedido $origen,
        PedidoItem|int $itemOrigen,
        Pedido $destino,
        int $cantidad,
        bool $confirmarMismoDia,
        User $usuario,
        ?string $notas = null,
    ): TrasladoDirecto {
        $itemOrigenId = $itemOrigen instanceof PedidoItem ? (int) $itemOrigen->getKey() : $itemOrigen;

        if ($cantidad < 1) {
            throw ValidationException::withMessages([
                'cantidad' => 'Indicá al menos una unidad para trasladar.',
            ]);
        }

        if ($origen->getKey() === $destino->getKey()) {
            throw ValidationException::withMessages([
                'destino' => 'El pedido destino debe ser distinto del pedido origen.',
            ]);
        }

        $notas = $this->textoONulo($notas);

        if ($notas !== null && mb_strlen($notas) > 500) {
            throw ValidationException::withMessages([
                'notas' => 'Las notas no pueden superar los 500 caracteres.',
            ]);
        }

        $itemInicial = PedidoItem::query()
            ->whereKey($itemOrigenId)
            ->where('pedido_id', $origen->getKey())
            ->first();

        if ($itemInicial === null) {
            throw ValidationException::withMessages([
                'itemOrigen' => 'Elegí un equipo del pedido origen.',
            ]);
        }

        $productoId = (int) $itemInicial->producto_id;

        return DB::transaction(function () use ($origen, $itemOrigenId, $destino, $cantidad, $confirmarMismoDia, $usuario, $notas, $productoId): TrasladoDirecto {
            // Bloqueo del producto afectado.
            $producto = Producto::query()->whereKey($productoId)->orderBy('id')->lockForUpdate()->firstOrFail();

            // Bloqueo de ambos pedidos en orden ascendente por ID.
            $idsPedidos = [$origen->getKey(), $destino->getKey()];
            sort($idsPedidos);

            $pedidosBloqueados = Pedido::query()
                ->whereIn('id', $idsPedidos)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $pedidoOrigen = $pedidosBloqueados->get($origen->getKey());
            $pedidoDestino = $pedidosBloqueados->get($destino->getKey());

            if ($pedidoOrigen === null || $pedidoOrigen->estado !== EstadoPedido::EnEvento) {
                throw ValidationException::withMessages([
                    'origen' => 'Solo se pueden trasladar equipos de pedidos en evento.',
                ]);
            }

            if ($pedidoDestino === null || ! in_array($pedidoDestino->estado, [EstadoPedido::Confirmado, EstadoPedido::Preparado], true)) {
                throw ValidationException::withMessages([
                    'destino' => 'El pedido destino debe estar confirmado o preparado para recibir un traslado directo.',
                ]);
            }

            $itemsOrigen = PedidoItem::query()
                ->where('pedido_id', $pedidoOrigen->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $itemsDestino = PedidoItem::query()
                ->where('pedido_id', $pedidoDestino->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $itemOrigenBloqueado = $itemsOrigen->get($itemOrigenId);

            if ($itemOrigenBloqueado === null) {
                throw ValidationException::withMessages([
                    'itemOrigen' => 'Elegí un equipo del pedido origen.',
                ]);
            }

            $itemDestino = $itemsDestino->firstWhere('producto_id', $productoId);

            if ($itemDestino === null) {
                throw ValidationException::withMessages([
                    'destino' => "El pedido destino no incluye {$producto->nombre}.",
                ]);
            }

            $pendiente = $itemOrigenBloqueado->pendienteDeDevolucion();

            if ($cantidad > $pendiente) {
                throw ValidationException::withMessages([
                    'cantidad' => $pendiente === 0
                        ? "El pedido origen no tiene unidades pendientes de {$producto->nombre}."
                        : "Solo quedan {$pendiente} ".($pendiente === 1 ? 'unidad pendiente' : 'unidades pendientes')." de {$producto->nombre} en el pedido origen.",
                ]);
            }

            $necesidad = $itemDestino->necesidadDesdeDeposito();

            if ($cantidad > $necesidad) {
                throw ValidationException::withMessages([
                    'cantidad' => $necesidad === 0
                        ? "El pedido destino ya tiene cubiertas todas las unidades de {$producto->nombre} con otros traslados."
                        : "El pedido destino solo necesita {$necesidad} ".($necesidad === 1 ? 'unidad' : 'unidades')." de {$producto->nombre} desde el depósito.",
                ]);
            }

            $mismoDia = $this->esMismoDia($pedidoOrigen, $pedidoDestino);

            if ($mismoDia && ! $confirmarMismoDia) {
                throw ValidationException::withMessages([
                    'confirmacion' => "El pedido destino sale el mismo día en que se devuelve el pedido origen ({$pedidoDestino->fechaSalidaFormateada()}). Confirmá el traslado directo para continuar.",
                ]);
            }

            $itemOrigenBloqueado->cantidad_transferida += $cantidad;
            $itemOrigenBloqueado->save();

            $itemDestino->cantidad_trasladada += $cantidad;
            $itemDestino->save();

            $traslado = TrasladoDirecto::create([
                'pedido_origen_id' => $pedidoOrigen->getKey(),
                'pedido_destino_id' => $pedidoDestino->getKey(),
                'pedido_item_origen_id' => $itemOrigenBloqueado->getKey(),
                'pedido_item_destino_id' => $itemDestino->getKey(),
                'producto_id' => $productoId,
                'cantidad' => $cantidad,
                'fecha' => now()->toDateString(),
                'mismo_dia' => $mismoDia,
                'notas' => $notas,
                'user_id' => $usuario->getKey(),
            ]);

            // El pedido origen se cierra si ya no quedan unidades pendientes.
            $pendienteRestante = PedidoItem::query()
                ->where('pedido_id', $pedidoOrigen->getKey())
                ->get()
                ->sum(fn (PedidoItem $item) => $item->pendienteDeDevolucion());

            if ($pendienteRestante === 0) {
                $pedidoOrigen->estado = EstadoPedido::Cerrado;
                $pedidoOrigen->save();
            }

            return $traslado->fresh(['producto', 'pedidoOrigen', 'pedidoDestino', 'usuario']);
        });
    }

    /**
     * Indica si el pedido destino sale el mismo día en que se devuelve el origen.
     */
    public function esMismoDia(Pedido $origen, Pedido $destino): bool
    {
        return $origen->fecha_devolucion !== null
            && $destino->fecha_salida !== null
            && $origen->fecha_devolucion->toDateString() === $destino->fecha_salida->toDateString();
    }

    /**
     * Resuelve una incidencia pendiente: reingreso a stock o baja definitiva.
     *
     * @throws ValidationException
     */
    public function resolverIncidencia(
        Incidencia $incidencia,
        EstadoIncidencia|string $resolucion,
        ?string $notas,
        User $usuario,
    ): Incidencia {
        $nueva = $resolucion instanceof EstadoIncidencia ? $resolucion : EstadoIncidencia::tryFrom($resolucion);

        if ($nueva === null || ! in_array($nueva, EstadoIncidencia::resoluciones(), true)) {
            throw ValidationException::withMessages([
                'resolucion' => 'Elegí una resolución válida: reingreso a stock o baja definitiva.',
            ]);
        }

        $notas = $this->textoONulo($notas);

        if ($notas !== null && mb_strlen($notas) > 500) {
            throw ValidationException::withMessages([
                'resolucionNotas' => 'Las notas de resolución no pueden superar los 500 caracteres.',
            ]);
        }

        return DB::transaction(function () use ($incidencia, $nueva, $notas, $usuario): Incidencia {
            $producto = Producto::query()->whereKey($incidencia->producto_id)->lockForUpdate()->firstOrFail();

            $actual = Incidencia::query()->whereKey($incidencia->getKey())->lockForUpdate()->firstOrFail();

            if ($actual->estado !== EstadoIncidencia::Pendiente) {
                throw ValidationException::withMessages([
                    'estado' => 'La incidencia ya fue resuelta.',
                ]);
            }

            $cantidad = (int) $actual->cantidad;
            $total = (int) $producto->stock_total;
            $enReparacion = (int) $producto->en_reparacion;
            $fueraServicio = (int) $producto->fuera_servicio;

            $nuevoTotal = $total;
            $nuevoEnReparacion = $enReparacion;

            if ($actual->tipo === TipoIncidencia::Danado) {
                if ($enReparacion < $cantidad) {
                    throw ValidationException::withMessages([
                        'stock' => "No hay {$cantidad} ".($cantidad === 1 ? 'unidad' : 'unidades')." en reparación de {$producto->nombre} para resolver la incidencia. Revisá el stock del producto.",
                    ]);
                }

                $nuevoEnReparacion = $enReparacion - $cantidad;

                if ($nueva === EstadoIncidencia::Baja) {
                    $nuevoTotal = $total - $cantidad;
                }
            } elseif ($nueva === EstadoIncidencia::Reingreso) {
                // Faltante que reaparece: vuelve al stock total.
                $nuevoTotal = $total + $cantidad;
            }
            // Faltante + baja: el faltante ya se descontó del stock total al registrar la devolución.

            if ($nuevoTotal < $nuevoEnReparacion + $fueraServicio) {
                throw ValidationException::withMessages([
                    'stock' => "El ajuste dejaría el stock de {$producto->nombre} por debajo de las unidades en reparación o fuera de servicio.",
                ]);
            }

            $huboCambio = $nuevoTotal !== $total || $nuevoEnReparacion !== $enReparacion;

            if ($huboCambio) {
                $producto->stock_total = $nuevoTotal;
                $producto->en_reparacion = $nuevoEnReparacion;
                $producto->save();
            }

            $actual->estado = $nueva;
            $actual->resolucion_notas = $notas;
            $actual->resuelto_por = $usuario->getKey();
            $actual->resuelta_en = now();
            $actual->save();

            if ($huboCambio) {
                $tipoTexto = $actual->tipo === TipoIncidencia::Danado ? 'daño' : 'faltante';
                $resolucionTexto = $nueva === EstadoIncidencia::Reingreso ? 'reingreso a stock' : 'baja definitiva';

                $producto->movimientos()->create([
                    'user_id' => $usuario->getKey(),
                    'tipo' => TipoMovimiento::Resolucion,
                    'motivo' => "Incidencia {$actual->codigo()} ({$tipoTexto} · {$cantidad} u.) · {$resolucionTexto}",
                    'stock_total_anterior' => $total,
                    'stock_total_nuevo' => $nuevoTotal,
                    'en_reparacion_anterior' => $enReparacion,
                    'en_reparacion_nuevo' => $nuevoEnReparacion,
                    'fuera_servicio_anterior' => $fueraServicio,
                    'fuera_servicio_nuevo' => $fueraServicio,
                ]);
            }

            return $actual->fresh(['producto', 'pedido', 'usuario', 'resueltoPor']);
        });
    }

    /**
     * @param  array<int|string, array{devuelta?: mixed, danada?: mixed, faltante?: mixed, notas?: ?string}>  $lineas
     * @return array<int, array{devuelta: int, danada: int, faltante: int, notas: ?string}>
     *
     * @throws ValidationException
     */
    protected function normalizarLineas(array $lineas, ?string $notasGenerales): array
    {
        $normalizadas = [];
        $errores = [];

        foreach ($lineas as $clave => $fila) {
            $itemId = (int) $clave;

            if (! is_array($fila)) {
                $errores['lineas'] = 'Las cantidades informadas no son válidas.';

                continue;
            }

            $valores = [];

            foreach (['devuelta' => 'devueltas en buen estado', 'danada' => 'dañadas', 'faltante' => 'faltantes'] as $campo => $etiqueta) {
                $valor = $fila[$campo] ?? 0;
                $entero = filter_var($valor, FILTER_VALIDATE_INT);

                if ($entero === false || $entero < 0) {
                    $errores["lineas.{$itemId}.{$campo}"] = "Las unidades {$etiqueta} deben ser un número entero mayor o igual a 0.";

                    continue;
                }

                $valores[$campo] = $entero;
            }

            if (count($valores) < 3) {
                continue;
            }

            if ($valores['devuelta'] + $valores['danada'] + $valores['faltante'] === 0) {
                continue;
            }

            $notasLinea = $this->textoONulo($fila['notas'] ?? null);

            if ($notasLinea !== null && mb_strlen($notasLinea) > 500) {
                $errores["lineas.{$itemId}.notas"] = 'Las notas de la incidencia no pueden superar los 500 caracteres.';

                continue;
            }

            $normalizadas[$itemId] = $valores + ['notas' => $notasLinea ?? $notasGenerales];
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        return $normalizadas;
    }

    protected function textoONulo(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }

        $texto = trim($texto);

        return $texto === '' ? null : $texto;
    }
}
