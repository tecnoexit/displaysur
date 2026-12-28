<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\User;
use App\Services\PlanoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlanoServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@displaysur.com.ar')->firstOrFail();
    }

    private function pedido(int $numero): Pedido
    {
        return Pedido::where('codigo', 'PED-'.now()->year.'-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT))
            ->firstOrFail();
    }

    private function servicio(): PlanoService
    {
        return app(PlanoService::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function contenidoValido(): array
    {
        return $this->servicio()->contenidoInicial($this->pedido(2));
    }

    public function test_el_contenido_inicial_trae_un_escenario_principal(): void
    {
        $contenido = $this->contenidoValido();

        $this->assertSame(PlanoService::VERSION, $contenido['version']);
        $this->assertSame(['ancho' => 1600, 'alto' => 1000, 'fondo' => '#fbfaf7', 'grilla' => 20], $contenido['escenario']);
        $this->assertCount(1, $contenido['elementos']);

        $escenario = $contenido['elementos'][0];
        $this->assertSame('escenario-principal', $escenario['id']);
        $this->assertSame('escenario', $escenario['tipo']);
        $this->assertSame('Escenario principal', $escenario['nombre']);
        $this->assertSame(640.0, (float) $escenario['ancho']);
        $this->assertSame(160.0, (float) $escenario['alto']);
    }

    public function test_guardar_crea_el_plano_del_pedido_con_el_ultimo_editor(): void
    {
        $admin = $this->admin();
        $pedido = $this->pedido(2);

        $plano = $this->servicio()->guardar($pedido, $this->contenidoValido(), $admin);

        $this->assertSame(1, PlanoEvento::where('pedido_id', $pedido->id)->count());
        $this->assertSame(2, PlanoEvento::count());
        $this->assertSame($pedido->id, $plano->pedido_id);
        $this->assertSame($admin->id, $plano->user_id);
        $this->assertSame(1, $plano->totalElementos());
        $this->assertSame('Escenario principal', $plano->elementos()[0]['nombre']);
        $this->assertDatabaseHas('planes_evento', [
            'id' => $plano->id,
            'pedido_id' => $pedido->id,
            'user_id' => $admin->id,
        ]);
        $this->assertTrue($pedido->fresh()->plano->is($plano));
        $this->assertSame($admin->name, $plano->usuario->name);
    }

    public function test_guardar_actualiza_el_mismo_plano_y_registra_el_nuevo_editor(): void
    {
        $admin = $this->admin();
        $pedido = $this->pedido(2);

        $plano = $this->servicio()->guardar($pedido, $this->contenidoValido(), $admin);

        $otroAdmin = User::factory()->create();
        $otroAdmin->assignRole('Administrador');

        $contenido = $this->contenidoValido();
        $contenido['elementos'][] = [
            'id' => 'pantalla-1',
            'tipo' => 'pantalla',
            'nombre' => 'Pantalla LED',
            'x' => 100,
            'y' => 560,
            'ancho' => 220,
            'alto' => 70,
            'rotacion' => 0,
            'color' => '#12243b',
            'notas' => '',
        ];

        $actualizado = $this->servicio()->guardar($pedido, $contenido, $otroAdmin);

        $this->assertSame(1, PlanoEvento::where('pedido_id', $pedido->id)->count());
        $this->assertSame(2, PlanoEvento::count());
        $this->assertSame($plano->id, $actualizado->id);
        $this->assertSame($otroAdmin->id, $actualizado->user_id);
        $this->assertSame(2, $actualizado->totalElementos());
        $this->assertSame(2, $pedido->fresh()->plano->totalElementos());
    }

    public function test_validar_normaliza_colores_textos_decimales_y_descarta_claves_desconocidas(): void
    {
        $contenido = $this->contenidoValido();
        $contenido['escenario']['fondo'] = '#FBFAF7';
        $contenido['escenario']['ancho'] = '1920';
        $contenido['elementos'][0]['nombre'] = '  Escenario principal  ';
        $contenido['elementos'][0]['color'] = '#0C192B';
        $contenido['elementos'][0]['x'] = 480.126;
        $contenido['elementos'][0]['rotacion'] = 45.556;
        $contenido['elementos'][0]['notas'] = '  Frente hacia el público  ';
        $contenido['elementos'][0]['desconocido'] = 'se descarta';
        $contenido['extra'] = 'se descarta';

        $limpio = $this->servicio()->validar($contenido);

        $this->assertSame('#fbfaf7', $limpio['escenario']['fondo']);
        $this->assertSame(1920, $limpio['escenario']['ancho']);
        $this->assertSame('Escenario principal', $limpio['elementos'][0]['nombre']);
        $this->assertSame('#0c192b', $limpio['elementos'][0]['color']);
        $this->assertSame(480.13, $limpio['elementos'][0]['x']);
        $this->assertSame(45.56, $limpio['elementos'][0]['rotacion']);
        $this->assertSame('Frente hacia el público', $limpio['elementos'][0]['notas']);
        $this->assertArrayNotHasKey('extra', $limpio);
        $this->assertArrayNotHasKey('desconocido', $limpio['elementos'][0]);
        $this->assertSame(
            ['id', 'tipo', 'nombre', 'x', 'y', 'ancho', 'alto', 'rotacion', 'color', 'notas'],
            array_keys($limpio['elementos'][0]),
        );
    }

    public function test_acepta_un_plano_sin_elementos_y_todos_los_tipos_disponibles(): void
    {
        $vacio = $this->contenidoValido();
        $vacio['elementos'] = [];

        $limpio = $this->servicio()->validar($vacio);
        $this->assertSame([], $limpio['elementos']);

        $contenido = $this->contenidoValido();
        $contenido['elementos'] = [];

        foreach (PlanoService::TIPOS as $indice => $tipo) {
            $contenido['elementos'][] = [
                'id' => 'elemento-'.$indice,
                'tipo' => $tipo,
                'nombre' => PlanoService::ETIQUETAS[$tipo],
                'x' => 20 * $indice,
                'y' => 20 * $indice,
                'ancho' => 120,
                'alto' => 80,
                'rotacion' => 0,
                'color' => PlanoService::COLORES[$tipo],
                'notas' => '',
            ];
        }

        $limpio = $this->servicio()->validar($contenido);
        $this->assertCount(count(PlanoService::TIPOS), $limpio['elementos']);
    }

    public function test_rechaza_datos_invalidos_con_mensajes_en_espanol(): void
    {
        $casos = [
            'version distinta' => function (array &$c): void {
                $c['version'] = 2;
            },
            'version faltante' => function (array &$c): void {
                unset($c['version']);
            },
            'escenario faltante' => function (array &$c): void {
                unset($c['escenario']);
            },
            'ancho de escenario menor al minimo' => function (array &$c): void {
                $c['escenario']['ancho'] = 799;
            },
            'alto de escenario mayor al maximo' => function (array &$c): void {
                $c['escenario']['alto'] = 3001;
            },
            'grilla fuera de rango' => function (array &$c): void {
                $c['escenario']['grilla'] = 4;
            },
            'fondo no hexadecimal' => function (array &$c): void {
                $c['escenario']['fondo'] = '#fff';
            },
            'elementos faltantes' => function (array &$c): void {
                unset($c['elementos']);
            },
            'tipo de elemento invalido' => function (array &$c): void {
                $c['elementos'][0]['tipo'] = 'cohete';
            },
            'color de elemento invalido' => function (array &$c): void {
                $c['elementos'][0]['color'] = 'rojo';
            },
            'id con caracteres invalidos' => function (array &$c): void {
                $c['elementos'][0]['id'] = 'escenario principal';
            },
            'id demasiado largo' => function (array &$c): void {
                $c['elementos'][0]['id'] = str_repeat('a', 41);
            },
            'id duplicado' => function (array &$c): void {
                $c['elementos'][] = $c['elementos'][0];
            },
            'posicion x fuera de rango' => function (array &$c): void {
                $c['elementos'][0]['x'] = 20001;
            },
            'posicion y fuera de rango' => function (array &$c): void {
                $c['elementos'][0]['y'] = -10001;
            },
            'ancho de elemento menor al minimo' => function (array &$c): void {
                $c['elementos'][0]['ancho'] = 9;
            },
            'alto de elemento mayor al maximo' => function (array &$c): void {
                $c['elementos'][0]['alto'] = 4001;
            },
            'rotacion fuera de rango' => function (array &$c): void {
                $c['elementos'][0]['rotacion'] = 361;
            },
            'nombre demasiado largo' => function (array &$c): void {
                $c['elementos'][0]['nombre'] = str_repeat('n', 81);
            },
            'notas demasiado largas' => function (array &$c): void {
                $c['elementos'][0]['notas'] = str_repeat('n', 301);
            },
        ];

        foreach ($casos as $etiqueta => $mutar) {
            $contenido = $this->contenidoValido();
            $mutar($contenido);

            try {
                $this->servicio()->validar($contenido);
                $this->fail("El caso «{$etiqueta}» debería haber fallado la validación.");
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors(), "El caso «{$etiqueta}» no devolvió errores.");
            }
        }
    }

    public function test_los_mensajes_de_error_de_validacion_estan_en_espanol(): void
    {
        $contenido = $this->contenidoValido();
        $contenido['escenario']['fondo'] = 'blanco';
        $contenido['elementos'][0]['color'] = 'negro';
        $contenido['elementos'][0]['id'] = 'id inválido';

        try {
            $this->servicio()->validar($contenido);
            $this->fail('La validación debería haber fallado.');
        } catch (ValidationException $e) {
            $errores = Arr::flatten($e->errors());

            $this->assertStringContainsString('fondo del escenario debe ser un color hexadecimal válido', implode(' ', $errores));
            $this->assertStringContainsString('color del elemento debe ser un color hexadecimal válido', implode(' ', $errores));
            $this->assertStringContainsString('identificador del elemento solo puede tener letras, números, guiones y guiones bajos', implode(' ', $errores));
        }
    }

    public function test_rechaza_mas_de_300_elementos(): void
    {
        $contenido = $this->contenidoValido();
        $contenido['elementos'] = [];

        for ($i = 0; $i <= PlanoService::MAX_ELEMENTOS; $i++) {
            $contenido['elementos'][] = [
                'id' => 'el-'.$i,
                'tipo' => 'silla',
                'nombre' => 'Silla '.$i,
                'x' => 0,
                'y' => 0,
                'ancho' => 46,
                'alto' => 46,
                'rotacion' => 0,
                'color' => '#64748b',
                'notas' => '',
            ];
        }

        try {
            $this->servicio()->validar($contenido);
            $this->fail('La validación debería haber fallado con 301 elementos.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('elementos', $e->errors());
            $this->assertStringContainsString('300 elementos', implode(' ', Arr::flatten($e->errors())));
        }
    }

    public function test_guardar_no_persiste_si_la_validacion_falla(): void
    {
        $contenido = $this->contenidoValido();
        $contenido['elementos'][0]['color'] = 'rojo';
        $pedido = $this->pedido(2);

        try {
            $this->servicio()->guardar($pedido, $contenido, $this->admin());
            $this->fail('Guardar debería lanzar ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('elementos.0.color', $e->errors());
        }

        $this->assertSame(0, PlanoEvento::where('pedido_id', $pedido->id)->count());
        $this->assertSame(1, PlanoEvento::count());
    }

    public function test_eliminar_el_pedido_elimina_su_plano(): void
    {
        $pedido = $this->pedido(1);

        $this->assertNotNull($pedido->plano);
        $this->assertSame(22, $pedido->plano->totalElementos());

        $pedido->delete();

        $this->assertSame(0, PlanoEvento::count());
    }
}
