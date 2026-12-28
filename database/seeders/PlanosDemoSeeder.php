<?php

namespace Database\Seeders;

use App\Models\Pedido;
use App\Models\User;
use App\Services\PlanoService;
use Illuminate\Database\Seeder;

/**
 * Plano de ejemplo para el Congreso Internacional de Tecnología (PED-AAAA-0001):
 * escenario con pantalla LED principal, TVs laterales, cabina de traducción,
 * parlantes, micrófonos, zonas de acreditación y catering, mesas y sillas.
 */
class PlanosDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@displaysur.com.ar')->first();
        $pedido = Pedido::where('codigo', 'PED-'.now()->year.'-0001')->first();

        if ($admin === null || $pedido === null || $pedido->plano()->exists()) {
            return;
        }

        app(PlanoService::class)->guardar($pedido, self::contenido(), $admin);
    }

    /**
     * @return array<string, mixed>
     */
    public static function contenido(): array
    {
        $elemento = fn (string $id, string $tipo, string $nombre, float $x, float $y, float $ancho, float $alto, string $color, string $notas = ''): array => [
            'id' => $id,
            'tipo' => $tipo,
            'nombre' => $nombre,
            'x' => $x,
            'y' => $y,
            'ancho' => $ancho,
            'alto' => $alto,
            'rotacion' => 0,
            'color' => $color,
            'notas' => $notas,
        ];

        return [
            'version' => PlanoService::VERSION,
            'escenario' => [
                'ancho' => 1600,
                'alto' => 1000,
                'fondo' => '#fbfaf7',
                'grilla' => 20,
            ],
            'elementos' => [
                $elemento('pantalla-principal', 'pantalla', 'Pantalla LED principal', 550, 36, 500, 56, '#12243b', 'Muro LED de 6 × 3 m detrás del escenario, con estructura de fondo.'),
                $elemento('tv-izquierda', 'tv', 'TV lateral izquierda', 330, 60, 100, 68, '#1b3350', 'TV 75" sobre soporte de piso para el público lateral.'),
                $elemento('tv-derecha', 'tv', 'TV lateral derecha', 1170, 60, 100, 68, '#1b3350', 'TV 75" sobre soporte de piso para el público lateral.'),
                $elemento('escenario-principal', 'escenario', 'Escenario principal', 450, 110, 700, 170, '#0c192b', 'Tarima de 10 × 2,4 m con frente hacia el público.'),
                $elemento('parlante-izquierdo', 'parlante', 'Parlante izquierdo', 360, 150, 56, 86, '#12243b', 'Parlante principal izquierdo sobre trípode.'),
                $elemento('parlante-derecho', 'parlante', 'Parlante derecho', 1184, 150, 56, 86, '#12243b', 'Parlante principal derecho sobre trípode.'),
                $elemento('cabina-traduccion', 'cabina', 'Cabina de traducción', 1290, 110, 170, 120, '#12243b', 'Cabina para 2 intérpretes con transmisores RX8.'),
                $elemento('microfono-1', 'microfono', 'Micrófono de mano 1', 640, 214, 48, 48, '#1b3350', 'Micrófono inalámbrico de mano para el orador principal.'),
                $elemento('microfono-2', 'microfono', 'Micrófono de mano 2', 700, 214, 48, 48, '#1b3350', 'Micrófono inalámbrico de mano para preguntas del público.'),
                $elemento('microfono-3', 'microfono', 'Micrófono de solapa', 910, 214, 48, 48, '#1b3350', 'Micrófono de solapa para el moderador.'),
                $elemento('zona-acreditaciones', 'zona', 'Zona de acreditaciones', 60, 780, 280, 160, '#0ea5e9', 'Dos mesas de registro y entrega de credenciales junto al ingreso.'),
                $elemento('zona-catering', 'zona', 'Zona de catering', 1260, 760, 280, 180, '#10b981', 'Servicio de café y agua para las pausas.'),
                $elemento('mesa-1', 'mesa', 'Mesa 1', 500, 620, 130, 78, '#b08a5a', 'Mesa redonda para 6 asistentes.'),
                $elemento('mesa-2', 'mesa', 'Mesa 2', 735, 620, 130, 78, '#b08a5a', 'Mesa redonda para 6 asistentes.'),
                $elemento('mesa-3', 'mesa', 'Mesa 3', 970, 620, 130, 78, '#b08a5a', 'Mesa redonda para 6 asistentes.'),
                $elemento('silla-1', 'silla', 'Silla 1', 545, 566, 46, 46, '#64748b'),
                $elemento('silla-2', 'silla', 'Silla 2', 545, 706, 46, 46, '#64748b'),
                $elemento('silla-3', 'silla', 'Silla 3', 780, 566, 46, 46, '#64748b'),
                $elemento('silla-4', 'silla', 'Silla 4', 780, 706, 46, 46, '#64748b'),
                $elemento('silla-5', 'silla', 'Silla 5', 1015, 566, 46, 46, '#64748b'),
                $elemento('silla-6', 'silla', 'Silla 6', 1015, 706, 46, 46, '#64748b'),
                $elemento('etiqueta-pasillo', 'etiqueta', 'Pasillo central', 640, 880, 320, 44, '#0c192b'),
            ],
        ];
    }
}
