<?php

namespace Database\Seeders;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\Seeder;

class PedidosDemoSeeder extends Seeder
{
    /**
     * Pedidos de ejemplo en distintos estados con cantidades válidas para el catálogo demo.
     * Los códigos fijos hacen que el seeder sea idempotente.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->first();

        $pedidos = [
            [
                'codigo' => 'PED-'.now()->year.'-0001',
                'cliente' => 'Congreso Internacional de Tecnología',
                'evento' => 'Keynote de Innovación',
                'lugar' => 'Centro de Convenciones · Salón Principal',
                'contacto' => 'Lucía Pereyra · 11 4521-8890',
                'notas' => 'Montaje de pantalla principal y sistema de traducción simultánea.',
                'fecha_salida' => now()->addDays(3)->toDateString(),
                'fecha_devolucion' => now()->addDays(5)->toDateString(),
                'estado' => EstadoPedido::Confirmado,
                'items' => [
                    'TV-75-4K' => 2,
                    'PAN-3X2' => 4,
                    'TRA-RX8' => 10,
                    'CAB-XLR10' => 6,
                ],
            ],
            [
                'codigo' => 'PED-'.now()->year.'-0002',
                'cliente' => 'Teatro Municipal',
                'evento' => 'Gala de Primavera',
                'lugar' => 'Teatro Municipal · Sala Mayor',
                'contacto' => 'Andrés Ruiz · 11 6012-3344',
                'notas' => 'Revisar baterías de los equipos inalámbricos antes del despacho.',
                'fecha_salida' => now()->addDays(1)->toDateString(),
                'fecha_devolucion' => now()->addDays(2)->toDateString(),
                'estado' => EstadoPedido::Preparado,
                'items' => [
                    'MIC-MANO' => 6,
                    'MIC-SOLAPA' => 4,
                    'SOP-PISO' => 2,
                ],
            ],
            [
                'codigo' => 'PED-'.now()->year.'-0003',
                'cliente' => 'Universidad Nacional',
                'evento' => 'Jornadas de Ingeniería',
                'lugar' => 'Aula Magna',
                'contacto' => 'Sofía Medina · 11 5540-1122',
                'notas' => 'Pedido en armado, pendiente de definir la cantidad de soportes.',
                'fecha_salida' => now()->addDays(12)->toDateString(),
                'fecha_devolucion' => now()->addDays(13)->toDateString(),
                'estado' => EstadoPedido::Borrador,
                'items' => [
                    'SOP-TRIP55' => 3,
                    'CAB-ALIM15' => 4,
                ],
            ],
            [
                'codigo' => 'PED-'.now()->year.'-0004',
                'cliente' => 'Andes Eventos',
                'evento' => 'Lanzamiento de Producto',
                'lugar' => 'Hotel Puerto · Salón Aurora',
                'contacto' => 'Diego Castro · 11 3309-7741',
                'notas' => 'Equipos en evento, devolución prevista para mañana.',
                'fecha_salida' => now()->subDay()->toDateString(),
                'fecha_devolucion' => now()->addDay()->toDateString(),
                'estado' => EstadoPedido::EnEvento,
                'items' => [
                    'MIC-DINAMICO' => 4,
                    'TRA-TX' => 2,
                    'CAB-XLR10' => 4,
                ],
            ],
        ];

        $productos = Producto::query()->pluck('id', 'codigo');

        foreach ($pedidos as $datos) {
            if (Pedido::where('codigo', $datos['codigo'])->exists()) {
                continue;
            }

            $items = $datos['items'];
            unset($datos['items']);

            $pedido = Pedido::create($datos + ['user_id' => $admin?->id]);

            foreach ($items as $codigo => $cantidad) {
                if (! $productos->has($codigo)) {
                    continue;
                }

                $pedido->items()->create([
                    'producto_id' => $productos[$codigo],
                    'cantidad' => $cantidad,
                ]);
            }
        }
    }
}
