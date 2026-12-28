<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Calcula la disponibilidad real de un producto por intervalo [salida, devolución).
 *
 * Las unidades se rigen por la invariante T = Q + F + A + R + D:
 * - C = T − Q − F (disponible físico en el depósito).
 * - A = pendiente de devolución de pedidos en_evento + cantidad_trasladada de
 *   pedidos confirmado/preparado (unidades comprometidas sin importar las fechas).
 * - P = pico de demanda de pedidos confirmado/preparado en el intervalo.
 * - Disponible para un intervalo = max(0, C − A − P).
 *
 * El intervalo es semiabierto: un pedido que devuelve el día D libera esas
 * unidades para otro pedido que sale el mismo día D.
 */
class DisponibilidadService
{
    /**
     * @return array{0: int, 1: int} [apartado, pico de demanda futura]
     */
    public function compromisos(Producto $producto, ?int $excluirPedidoId = null): array
    {
        $filas = $this->filasDelProducto($producto, $excluirPedidoId);
        [$apartado] = $this->calcularApartado($filas);

        return [$apartado, $this->picoDemanda($this->soloReservas($filas), now()->startOfDay())];
    }

    /**
     * @return array{disponible_fisico: int, apartado: int, pico_intervalo: int, disponible: int}
     */
    public function detalleParaIntervalo(
        Producto $producto,
        Carbon|string $desde,
        Carbon|string $hasta,
        ?int $excluirPedidoId = null,
    ): array {
        $fisico = max(0, (int) $producto->stock_total - (int) $producto->en_reparacion - (int) $producto->fuera_servicio);
        $filas = $this->filasDelProducto($producto, $excluirPedidoId);
        [$apartado] = $this->calcularApartado($filas);
        $pico = $this->picoDemanda($this->soloReservas($filas), Carbon::parse($desde)->startOfDay(), Carbon::parse($hasta)->startOfDay());

        return [
            'disponible_fisico' => $fisico,
            'apartado' => $apartado,
            'pico_intervalo' => $pico,
            'disponible' => max(0, $fisico - $apartado - $pico),
        ];
    }

    public function disponibleParaIntervalo(
        Producto $producto,
        Carbon|string $desde,
        Carbon|string $hasta,
        ?int $excluirPedidoId = null,
    ): int {
        return $this->detalleParaIntervalo($producto, $desde, $hasta, $excluirPedidoId)['disponible'];
    }

    /**
     * @return Collection<int, object>
     */
    protected function filasDelProducto(Producto $producto, ?int $excluirPedidoId = null): Collection
    {
        if ($producto->getKey() === null) {
            return collect();
        }

        return PedidoItem::query()
            ->join('pedidos', 'pedidos.id', '=', 'pedido_items.pedido_id')
            ->where('pedido_items.producto_id', $producto->getKey())
            ->when(
                $excluirPedidoId !== null,
                fn ($consulta) => $consulta->where('pedido_items.pedido_id', '!=', $excluirPedidoId),
            )
            ->select([
                'pedidos.estado',
                'pedidos.fecha_salida',
                'pedidos.fecha_devolucion',
                'pedido_items.cantidad',
                'pedido_items.cantidad_trasladada',
                'pedido_items.cantidad_devuelta',
                'pedido_items.cantidad_transferida',
                'pedido_items.cantidad_danada',
                'pedido_items.cantidad_faltante',
            ])
            ->get();
    }

    /**
     * @param  Collection<int, object>  $filas
     */
    protected function calcularApartado(Collection $filas): array
    {
        $apartado = 0;

        foreach ($filas as $fila) {
            if ($fila->estado === EstadoPedido::EnEvento->value) {
                $apartado += max(
                    0,
                    (int) $fila->cantidad
                    - (int) $fila->cantidad_devuelta
                    - (int) $fila->cantidad_transferida
                    - (int) $fila->cantidad_danada
                    - (int) $fila->cantidad_faltante,
                );
            } elseif ($this->esReservaActiva($fila->estado)) {
                $apartado += max(0, (int) $fila->cantidad_trasladada);
            }
        }

        return [$apartado];
    }

    protected function esReservaActiva(string $estado): bool
    {
        return in_array($estado, [EstadoPedido::Confirmado->value, EstadoPedido::Preparado->value], true);
    }

    /**
     * @param  Collection<int, object>  $filas
     * @return Collection<int, object>
     */
    protected function soloReservas(Collection $filas): Collection
    {
        return $filas->filter(fn (object $fila) => $this->esReservaActiva($fila->estado));
    }

    /**
     * Pico de unidades simultáneamente demandadas en [inicio, fin) usando barrido de fechas.
     * Si fin es null, el horizonte se extiende hasta la última devolución conocida.
     *
     * @param  Collection<int, object>  $filas
     */
    protected function picoDemanda(Collection $filas, Carbon $inicio, ?Carbon $fin = null): int
    {
        $eventos = [];
        $activas = 0;

        foreach ($filas as $fila) {
            $necesidad = max(0, (int) $fila->cantidad - (int) $fila->cantidad_trasladada);

            if ($necesidad === 0) {
                continue;
            }

            $salida = Carbon::parse($fila->fecha_salida)->startOfDay();
            $devolucion = Carbon::parse($fila->fecha_devolucion)->startOfDay();

            if ($devolucion->lte($salida)) {
                continue;
            }

            if ($salida->lte($inicio)) {
                if ($devolucion->gt($inicio)) {
                    $activas += $necesidad;

                    if ($fin === null || $devolucion->lt($fin)) {
                        $claveDevolucion = $devolucion->toDateString();
                        $eventos[$claveDevolucion] = ($eventos[$claveDevolucion] ?? 0) - $necesidad;
                    }
                }

                continue;
            }

            if ($fin !== null && $salida->gte($fin)) {
                continue;
            }

            $claveSalida = $salida->toDateString();
            $eventos[$claveSalida] = ($eventos[$claveSalida] ?? 0) + $necesidad;

            if ($fin === null || $devolucion->lt($fin)) {
                $claveDevolucion = $devolucion->toDateString();
                $eventos[$claveDevolucion] = ($eventos[$claveDevolucion] ?? 0) - $necesidad;
            }
        }

        $pico = $activas;
        ksort($eventos);

        foreach ($eventos as $delta) {
            $activas += $delta;
            $pico = max($pico, $activas);
        }

        return max(0, $pico);
    }
}
