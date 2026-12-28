<?php

namespace App\Services;

use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Calcula la fotografía de stock de un producto.
     *
     * T = stock_total, Q = en_reparacion, F = fuera_servicio.
     * C = T − Q − F (disponible físico).
     * A = apartado para pedidos activos (en_evento y traslados directos).
     * P = pico de demanda futura; R = min(P, C − A).
     * D = C − A − R (disponible para alquilar).
     * Invariante: T = Q + F + A + R + D.
     *
     * @return array{
     *     total: int,
     *     en_reparacion: int,
     *     fuera_servicio: int,
     *     disponible_fisico: int,
     *     apartado: int,
     *     reservado: int,
     *     disponible: int
     * }
     */
    public function resumen(Producto $producto): array
    {
        $total = max(0, (int) $producto->stock_total);
        $enReparacion = max(0, (int) $producto->en_reparacion);
        $fueraServicio = max(0, (int) $producto->fuera_servicio);

        $disponibleFisico = max(0, $total - $enReparacion - $fueraServicio);

        [$apartado, $picoDemandaFutura] = $this->compromisosDePedidos($producto);

        $apartado = min(max(0, $apartado), $disponibleFisico);
        $reservado = min(max(0, $picoDemandaFutura), max(0, $disponibleFisico - $apartado));
        $disponible = max(0, $disponibleFisico - $apartado - $reservado);

        return [
            'total' => $total,
            'en_reparacion' => $enReparacion,
            'fuera_servicio' => $fueraServicio,
            'disponible_fisico' => $disponibleFisico,
            'apartado' => $apartado,
            'reservado' => $reservado,
            'disponible' => $disponible,
        ];
    }

    /**
     * Compromisos de pedidos (apartado y pico de demanda futura) delegados
     * a DisponibilidadService. Sin pedidos, devuelve [0, 0].
     *
     * @return array{0: int, 1: int} [apartado, pico de demanda futura]
     */
    protected function compromisosDePedidos(Producto $producto): array
    {
        return app(DisponibilidadService::class)->compromisos($producto);
    }

    /**
     * Registra el movimiento de alta cuando el producto nace con stock.
     */
    public function registrarAlta(Producto $producto, ?User $usuario = null, string $motivo = 'Stock inicial'): ?Movimiento
    {
        if ($producto->stock_total === 0 && $producto->en_reparacion === 0 && $producto->fuera_servicio === 0) {
            return null;
        }

        return $producto->movimientos()->create([
            'user_id' => $usuario?->id,
            'tipo' => TipoMovimiento::Alta,
            'motivo' => $motivo,
            'stock_total_anterior' => 0,
            'stock_total_nuevo' => $producto->stock_total,
            'en_reparacion_anterior' => 0,
            'en_reparacion_nuevo' => $producto->en_reparacion,
            'fuera_servicio_anterior' => 0,
            'fuera_servicio_nuevo' => $producto->fuera_servicio,
        ]);
    }

    /**
     * Ajusta T, Q y F de forma atómica, bloqueando la fila del producto.
     *
     * @throws ValidationException
     */
    public function ajustar(
        Producto $producto,
        int $total,
        int $enReparacion,
        int $fueraServicio,
        string $motivo,
        ?User $usuario = null,
    ): Movimiento {
        return DB::transaction(function () use ($producto, $total, $enReparacion, $fueraServicio, $motivo, $usuario): Movimiento {
            $actual = Producto::query()->whereKey($producto->getKey())->lockForUpdate()->firstOrFail();

            $errores = [];

            if ($total < 0) {
                $errores['total'] = 'El stock total no puede ser negativo.';
            }

            if ($enReparacion < 0) {
                $errores['en_reparacion'] = 'Las unidades en reparación no pueden ser negativas.';
            }

            if ($fueraServicio < 0) {
                $errores['fuera_servicio'] = 'Las unidades fuera de servicio no pueden ser negativas.';
            }

            if (
                $errores === []
                && ($enReparacion + $fueraServicio) > $total
            ) {
                $errores['total'] = 'El stock total no puede ser menor que la suma de unidades en reparación y fuera de servicio.';
            }

            $motivo = trim($motivo);

            if ($motivo === '') {
                $errores['motivo'] = 'Indicá el motivo del ajuste.';
            }

            if ($errores !== []) {
                throw ValidationException::withMessages($errores);
            }

            if (
                (int) $actual->stock_total === $total
                && (int) $actual->en_reparacion === $enReparacion
                && (int) $actual->fuera_servicio === $fueraServicio
            ) {
                throw ValidationException::withMessages([
                    'total' => 'No hubo cambios en el stock. Modificá al menos un valor para registrar el ajuste.',
                ]);
            }

            $movimiento = $actual->movimientos()->create([
                'user_id' => $usuario?->id,
                'tipo' => TipoMovimiento::Ajuste,
                'motivo' => $motivo,
                'stock_total_anterior' => $actual->stock_total,
                'stock_total_nuevo' => $total,
                'en_reparacion_anterior' => $actual->en_reparacion,
                'en_reparacion_nuevo' => $enReparacion,
                'fuera_servicio_anterior' => $actual->fuera_servicio,
                'fuera_servicio_nuevo' => $fueraServicio,
            ]);

            $actual->update([
                'stock_total' => $total,
                'en_reparacion' => $enReparacion,
                'fuera_servicio' => $fueraServicio,
            ]);

            $producto->refresh();

            return $movimiento;
        });
    }
}
