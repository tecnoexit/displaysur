<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlanoService
{
    public const VERSION = 1;

    public const MAX_ELEMENTOS = 300;

    public const MAX_BYTES = 1_000_000;

    public const REGEX_COLOR = '/^#[0-9a-fA-F]{6}$/';

    /**
     * Tipos de elemento disponibles en el editor.
     *
     * @var array<int, string>
     */
    public const TIPOS = [
        'escenario',
        'pantalla',
        'tv',
        'parlante',
        'microfono',
        'cabina',
        'mesa',
        'silla',
        'zona',
        'etiqueta',
    ];

    /**
     * Nombre visible de cada tipo de elemento.
     *
     * @var array<string, string>
     */
    public const ETIQUETAS = [
        'escenario' => 'Escenario',
        'pantalla' => 'Pantalla LED',
        'tv' => 'TV / monitor',
        'parlante' => 'Parlante',
        'microfono' => 'Micrófono',
        'cabina' => 'Cabina',
        'mesa' => 'Mesa',
        'silla' => 'Silla',
        'zona' => 'Zona',
        'etiqueta' => 'Etiqueta',
    ];

    /**
     * Color por defecto de cada tipo de elemento.
     *
     * @var array<string, string>
     */
    public const COLORES = [
        'escenario' => '#0c192b',
        'pantalla' => '#12243b',
        'tv' => '#1b3350',
        'parlante' => '#12243b',
        'microfono' => '#1b3350',
        'cabina' => '#12243b',
        'mesa' => '#b08a5a',
        'silla' => '#64748b',
        'zona' => '#0ea5e9',
        'etiqueta' => '#0c192b',
    ];

    /**
     * Plano vacío con un escenario principal para empezar a dibujar.
     *
     * @return array<string, mixed>
     */
    public function contenidoInicial(Pedido $pedido): array
    {
        return [
            'version' => self::VERSION,
            'escenario' => [
                'ancho' => 1600,
                'alto' => 1000,
                'fondo' => '#fbfaf7',
                'grilla' => 20,
            ],
            'elementos' => [
                [
                    'id' => 'escenario-principal',
                    'tipo' => 'escenario',
                    'nombre' => 'Escenario principal',
                    'x' => 480,
                    'y' => 60,
                    'ancho' => 640,
                    'alto' => 160,
                    'rotacion' => 0,
                    'color' => '#0c192b',
                    'notas' => '',
                ],
            ],
        ];
    }

    /**
     * Valida y guarda el plano del pedido (uno por pedido) de forma transaccional.
     *
     * @param  array<string, mixed>  $contenido
     *
     * @throws ValidationException
     */
    public function guardar(Pedido $pedido, array $contenido, User $usuario): PlanoEvento
    {
        $limpio = $this->validar($contenido);

        return DB::transaction(function () use ($pedido, $limpio, $usuario): PlanoEvento {
            // Bloqueo sobre el pedido para serializar guardados concurrentes del mismo plano.
            $bloqueado = Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();

            $plano = PlanoEvento::query()
                ->where('pedido_id', $bloqueado->getKey())
                ->lockForUpdate()
                ->first();

            if ($plano === null) {
                $plano = new PlanoEvento(['pedido_id' => $bloqueado->getKey()]);
            }

            $plano->contenido = $limpio;
            $plano->user_id = $usuario->getKey();
            $plano->save();

            return $plano;
        });
    }

    /**
     * Valida el contenido del plano y lo devuelve normalizado (solo claves conocidas).
     *
     * @param  array<string, mixed>  $contenido
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validar(array $contenido): array
    {
        $validador = Validator::make($contenido, $this->reglas(), $this->mensajes(), $this->atributos());

        if ($validador->fails()) {
            throw new ValidationException($validador);
        }

        $datos = $validador->validated();
        $elementos = [];

        foreach ($datos['elementos'] as $elemento) {
            $elementos[] = [
                'id' => (string) $elemento['id'],
                'tipo' => (string) $elemento['tipo'],
                'nombre' => trim((string) ($elemento['nombre'] ?? '')),
                'x' => round((float) $elemento['x'], 2),
                'y' => round((float) $elemento['y'], 2),
                'ancho' => round((float) $elemento['ancho'], 2),
                'alto' => round((float) $elemento['alto'], 2),
                'rotacion' => round((float) $elemento['rotacion'], 2),
                'color' => strtolower((string) $elemento['color']),
                'notas' => trim((string) ($elemento['notas'] ?? '')),
            ];
        }

        return [
            'version' => self::VERSION,
            'escenario' => [
                'ancho' => (int) $datos['escenario']['ancho'],
                'alto' => (int) $datos['escenario']['alto'],
                'fondo' => strtolower((string) $datos['escenario']['fondo']),
                'grilla' => (int) $datos['escenario']['grilla'],
            ],
            'elementos' => $elementos,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reglas(): array
    {
        return [
            'version' => ['required', 'integer', 'in:'.self::VERSION],
            'escenario' => ['required', 'array'],
            'escenario.ancho' => ['required', 'integer', 'min:800', 'max:4000'],
            'escenario.alto' => ['required', 'integer', 'min:500', 'max:3000'],
            'escenario.fondo' => ['required', 'string', 'regex:'.self::REGEX_COLOR],
            'escenario.grilla' => ['required', 'integer', 'min:5', 'max:100'],
            'elementos' => ['present', 'array', 'max:'.self::MAX_ELEMENTOS],
            'elementos.*' => ['array'],
            'elementos.*.id' => ['required', 'string', 'max:40', 'distinct', 'regex:/^[A-Za-z0-9_-]+$/'],
            'elementos.*.tipo' => ['required', 'string', Rule::in(self::TIPOS)],
            'elementos.*.nombre' => ['nullable', 'string', 'max:80'],
            'elementos.*.x' => ['required', 'numeric', 'min:-10000', 'max:20000'],
            'elementos.*.y' => ['required', 'numeric', 'min:-10000', 'max:20000'],
            'elementos.*.ancho' => ['required', 'numeric', 'min:10', 'max:4000'],
            'elementos.*.alto' => ['required', 'numeric', 'min:10', 'max:4000'],
            'elementos.*.rotacion' => ['required', 'numeric', 'min:-360', 'max:360'],
            'elementos.*.color' => ['required', 'string', 'regex:'.self::REGEX_COLOR],
            'elementos.*.notas' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mensajes(): array
    {
        return [
            'elementos.max' => 'El plano puede tener como máximo :max elementos.',
            'escenario.fondo.regex' => 'El fondo del escenario debe ser un color hexadecimal válido (por ejemplo #fbfaf7).',
            'elementos.*.color.regex' => 'El color del elemento debe ser un color hexadecimal válido (por ejemplo #0c192b).',
            'elementos.*.id.regex' => 'El identificador del elemento solo puede tener letras, números, guiones y guiones bajos.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function atributos(): array
    {
        return [
            'version' => 'versión del plano',
            'escenario' => 'escenario',
            'escenario.ancho' => 'ancho del escenario',
            'escenario.alto' => 'alto del escenario',
            'escenario.fondo' => 'fondo del escenario',
            'escenario.grilla' => 'grilla',
            'elementos' => 'elementos',
            'elementos.*.id' => 'identificador del elemento',
            'elementos.*.tipo' => 'tipo de elemento',
            'elementos.*.nombre' => 'nombre del elemento',
            'elementos.*.x' => 'posición X',
            'elementos.*.y' => 'posición Y',
            'elementos.*.ancho' => 'ancho del elemento',
            'elementos.*.alto' => 'alto del elemento',
            'elementos.*.rotacion' => 'rotación',
            'elementos.*.color' => 'color del elemento',
            'elementos.*.notas' => 'notas del elemento',
        ];
    }
}
