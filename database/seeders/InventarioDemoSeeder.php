<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class InventarioDemoSeeder extends Seeder
{
    /**
     * Catálogo de ejemplo: categorías y productos con stock inicial.
     *
     * @var array<string, array{descripcion: string, productos: array<int, array{nombre: string, codigo: string, descripcion: string, stock_total: int, en_reparacion: int, fuera_servicio: int}>}>
     */
    public const INVENTARIO = [
        'Televisores' => [
            'descripcion' => 'Televisores LED y smart TV para eventos y presentaciones.',
            'productos' => [
                ['nombre' => 'TV LED 55" 4K', 'codigo' => 'TV-55-4K', 'descripcion' => 'Smart TV 55 pulgadas con soporte para HDMI y USB.', 'stock_total' => 12, 'en_reparacion' => 1, 'fuera_servicio' => 0],
                ['nombre' => 'TV LED 75" 4K', 'codigo' => 'TV-75-4K', 'descripcion' => 'Televisor grande para escenarios y salas principales.', 'stock_total' => 4, 'en_reparacion' => 0, 'fuera_servicio' => 0],
            ],
        ],
        'Pantallas LED' => [
            'descripcion' => 'Módulos de pantalla LED para armado de escenarios.',
            'productos' => [
                ['nombre' => 'Pantalla LED 3x2 m P3.9', 'codigo' => 'PAN-3X2', 'descripcion' => 'Panel LED interior P3.9 con estructura y cableado.', 'stock_total' => 16, 'en_reparacion' => 1, 'fuera_servicio' => 1],
                ['nombre' => 'Pantalla LED 2x1,5 m P3.9', 'codigo' => 'PAN-2X15', 'descripcion' => 'Panel LED compacto para escenarios chicos.', 'stock_total' => 8, 'en_reparacion' => 0, 'fuera_servicio' => 0],
            ],
        ],
        'Equipos de traducción' => [
            'descripcion' => 'Receptores y transmisores para traducción simultánea.',
            'productos' => [
                ['nombre' => 'Receptor de traducción 8 canales', 'codigo' => 'TRA-RX8', 'descripcion' => 'Receptor portátil con auriculares y selección de idioma.', 'stock_total' => 20, 'en_reparacion' => 1, 'fuera_servicio' => 0],
                ['nombre' => 'Transmisor de traducción digital', 'codigo' => 'TRA-TX', 'descripcion' => 'Transmisor central con antena y fuente.', 'stock_total' => 6, 'en_reparacion' => 0, 'fuera_servicio' => 0],
            ],
        ],
        'Micrófonos' => [
            'descripcion' => 'Micrófonos inalámbricos, de solapa y con pie.',
            'productos' => [
                ['nombre' => 'Micrófono inalámbrico de mano', 'codigo' => 'MIC-MANO', 'descripcion' => 'Sistema UHF con receptor y micrófono de mano.', 'stock_total' => 24, 'en_reparacion' => 2, 'fuera_servicio' => 1],
                ['nombre' => 'Micrófono de solapa inalámbrico', 'codigo' => 'MIC-SOLAPA', 'descripcion' => 'Kit inalámbrico con batería y pinza.', 'stock_total' => 18, 'en_reparacion' => 1, 'fuera_servicio' => 0],
                ['nombre' => 'Micrófono dinámico con pie', 'codigo' => 'MIC-DINAMICO', 'descripcion' => 'Micrófono vocal con pie de piso y cable XLR.', 'stock_total' => 10, 'en_reparacion' => 0, 'fuera_servicio' => 0],
            ],
        ],
        'Cables y conectores' => [
            'descripcion' => 'Cables de audio, video y alimentación.',
            'productos' => [
                ['nombre' => 'Cable HDMI 10 m', 'codigo' => 'CAB-HDMI10', 'descripcion' => 'Cable HDMI 2.0 de 10 metros.', 'stock_total' => 40, 'en_reparacion' => 2, 'fuera_servicio' => 3],
                ['nombre' => 'Cable XLR 10 m', 'codigo' => 'CAB-XLR10', 'descripcion' => 'Cable balanceado XLR macho-hembra de 10 metros.', 'stock_total' => 36, 'en_reparacion' => 0, 'fuera_servicio' => 2],
                ['nombre' => 'Cable de alimentación extendido 15 m', 'codigo' => 'CAB-ALIM15', 'descripcion' => 'Extensión eléctrica con estabilizador y tomacorriente.', 'stock_total' => 25, 'en_reparacion' => 1, 'fuera_servicio' => 0],
            ],
        ],
        'Soportería y accesorios' => [
            'descripcion' => 'Pies, trípodes y soportes para equipos.',
            'productos' => [
                ['nombre' => 'Trípode para TV de 55"', 'codigo' => 'SOP-TRIP55', 'descripcion' => 'Pie de piso regulable con bolsa de transporte.', 'stock_total' => 14, 'en_reparacion' => 1, 'fuera_servicio' => 0],
                ['nombre' => 'Soporte de piso para pantalla', 'codigo' => 'SOP-PISO', 'descripcion' => 'Base metálica con mástil para pantallas LED.', 'stock_total' => 10, 'en_reparacion' => 0, 'fuera_servicio' => 0],
            ],
        ],
    ];

    public function run(): void
    {
        $stock = app(StockService::class);

        foreach (self::INVENTARIO as $nombreCategoria => $datosCategoria) {
            $categoria = Categoria::firstOrCreate(
                ['nombre' => $nombreCategoria],
                ['descripcion' => $datosCategoria['descripcion']],
            );

            foreach ($datosCategoria['productos'] as $datosProducto) {
                $producto = Producto::firstOrCreate(
                    ['codigo' => $datosProducto['codigo']],
                    [
                        'categoria_id' => $categoria->id,
                        'nombre' => $datosProducto['nombre'],
                        'descripcion' => $datosProducto['descripcion'],
                        'stock_total' => $datosProducto['stock_total'],
                        'en_reparacion' => $datosProducto['en_reparacion'],
                        'fuera_servicio' => $datosProducto['fuera_servicio'],
                    ],
                );

                if ($producto->wasRecentlyCreated) {
                    $stock->registrarAlta($producto, null, 'Stock inicial de carga demo');
                }
            }
        }
    }
}
