<?php

namespace Database\Seeders;

use App\Enums\EstadoIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\Incidencia;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\User;
use App\Services\DevolucionService;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo de la Etapa 4 sobre los pedidos demo:
 * - Devolución parcial de Andes Eventos (PED-AAAA-0004) con un micrófono dañado
 *   (incidencia pendiente) y un transmisor faltante (incidencia resuelta).
 * - Traslado directo del micrófono restante a la gala del Teatro Municipal
 *   (PED-AAAA-0002), que sale el mismo día de la devolución del origen.
 *
 * No toca CAB-XLR10 para conservar las reservas demo de los tests de disponibilidad.
 */
class DevolucionesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->first();
        $origen = Pedido::where('codigo', 'PED-'.now()->year.'-0004')->first();
        $destino = Pedido::where('codigo', 'PED-'.now()->year.'-0002')->first();

        if ($admin === null || $origen === null || $destino === null) {
            return;
        }

        $yaCargado = $origen->items()
            ->where(function ($consulta): void {
                $consulta->where('cantidad_devuelta', '>', 0)
                    ->orWhere('cantidad_danada', '>', 0)
                    ->orWhere('cantidad_faltante', '>', 0)
                    ->orWhere('cantidad_transferida', '>', 0);
            })
            ->exists();

        if ($yaCargado) {
            return;
        }

        $items = $origen->items()->with('producto')->get()
            ->keyBy(fn (PedidoItem $item) => $item->producto?->codigo);

        $mic = $items->get('MIC-DINAMICO');
        $tra = $items->get('TRA-TX');

        if ($mic === null || $tra === null) {
            return;
        }

        $servicio = app(DevolucionService::class);

        // Devolución parcial: 2 micrófonos en buen estado, 1 dañado y 1 faltante;
        // del transmisor vuelve 1 y falta 1.
        $servicio->registrarDevolucion($origen, [
            $mic->id => [
                'devuelta' => 2,
                'danada' => 1,
                'faltante' => 0,
                'notas' => 'Cápsula con golpe en la rejilla; queda en reparación.',
            ],
            $tra->id => [
                'devuelta' => 1,
                'danada' => 0,
                'faltante' => 1,
                'notas' => 'No volvió uno de los transmisores; se reclama al cliente.',
            ],
        ], $admin);

        // El micrófono pendiente se entrega directo al Teatro Municipal, que sale el mismo día.
        PedidoItem::firstOrCreate(
            ['pedido_id' => $destino->id, 'producto_id' => $mic->producto_id],
            ['cantidad' => 1],
        );

        $servicio->registrarTraslado(
            $origen,
            $mic->id,
            $destino,
            1,
            true,
            $admin,
            'Se entrega directo en el Teatro Municipal al terminar el evento.',
        );

        // El transmisor faltante apareció y se reingresó a stock.
        $faltante = Incidencia::query()
            ->where('pedido_id', $origen->id)
            ->where('tipo', TipoIncidencia::Faltante->value)
            ->where('estado', EstadoIncidencia::Pendiente->value)
            ->first();

        if ($faltante !== null) {
            $servicio->resolverIncidencia(
                $faltante,
                EstadoIncidencia::Reingreso,
                'El cliente devolvió el transmisor al día siguiente; se reingresó a stock.',
                $admin,
            );
        }
    }
}
