<?php

namespace App\Livewire;

use App\Models\Pedido;
use App\Models\PlanoEvento;
use App\Services\PlanoService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use JsonException;
use Livewire\Component;

class EditorPlano extends Component
{
    public Pedido $pedido;

    public ?int $planoId = null;

    public bool $existePlano = false;

    public bool $puedeEditar = false;

    public string $contenidoJson = '';

    public int $totalElementos = 0;

    public ?string $guardadoEn = null;

    public ?string $guardadoPor = null;

    public function mount(Pedido $pedido, PlanoService $servicio): void
    {
        $this->authorize('viewAny', PlanoEvento::class);

        $this->pedido = $pedido;
        $this->puedeEditar = (bool) auth()->user()?->can('create', PlanoEvento::class);

        $plano = $pedido->plano()->with('usuario')->first();

        if ($plano !== null) {
            $this->existePlano = true;
            $this->planoId = $plano->id;
            $this->totalElementos = $plano->totalElementos();
            $this->guardadoEn = $this->formatearFecha($plano->updated_at);
            $this->guardadoPor = $plano->usuario?->name;
            $this->contenidoJson = $this->serializar($plano->contenido ?? []);
        } elseif ($this->puedeEditar) {
            $inicial = $servicio->contenidoInicial($pedido);
            $this->totalElementos = count($inicial['elementos']);
            $this->contenidoJson = $this->serializar($inicial);
        }
    }

    public function guardar(string $contenidoJson, PlanoService $servicio): void
    {
        $this->authorize('create', PlanoEvento::class);

        $this->resetErrorBag('contenido');

        $mensaje = $this->validarTexto($contenidoJson);

        if ($mensaje === null) {
            try {
                $datos = json_decode($contenidoJson, true, 32, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $datos = null;
            }

            if (! is_array($datos)) {
                $mensaje = 'No se pudo leer el plano. Intentá de nuevo.';
            } else {
                try {
                    $plano = $servicio->guardar($this->pedido, $datos, auth()->user());

                    $this->planoId = $plano->id;
                    $this->existePlano = true;
                    $this->totalElementos = $plano->totalElementos();
                    $this->guardadoEn = $this->formatearFecha($plano->updated_at);
                    $this->guardadoPor = auth()->user()->name;
                    $this->contenidoJson = $this->serializar($plano->contenido ?? []);

                    $this->dispatch(
                        'plano-guardado',
                        guardadoEn: $this->guardadoEn,
                        guardadoPor: $this->guardadoPor,
                        totalElementos: $this->totalElementos,
                        mensaje: 'Plano guardado correctamente.',
                    );

                    return;
                } catch (ValidationException $e) {
                    $mensaje = collect($e->errors())->flatten()->first()
                        ?? 'Revisá los datos del plano antes de guardar.';
                }
            }
        }

        $this->addError('contenido', $mensaje);
        $this->dispatch('plano-error', mensaje: $mensaje);
    }

    /**
     * Devuelve un mensaje de error si el texto recibido no es válido; null si se puede procesar.
     */
    private function validarTexto(string $contenidoJson): ?string
    {
        if (trim($contenidoJson) === '') {
            return 'El plano está vacío.';
        }

        if (strlen($contenidoJson) > PlanoService::MAX_BYTES) {
            return 'El plano es demasiado grande para guardarse.';
        }

        return null;
    }

    private function formatearFecha(?Carbon $fecha): ?string
    {
        return $fecha?->copy()
            ->timezone(config('app.timezone'))
            ->format('d/m/Y H:i');
    }

    /**
     * @param  array<string, mixed>  $contenido
     */
    private function serializar(array $contenido): string
    {
        return json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function render()
    {
        $contenido = $this->contenidoJson !== '' ? json_decode($this->contenidoJson, true) : null;

        $mensajeGuardado = $this->existePlano
            ? trim('Guardado '.($this->guardadoEn ?? ''))
            : 'Plano nuevo sin guardar';

        return view('livewire.editor-plano', [
            'pedido' => $this->pedido,
            'mensajeGuardado' => $mensajeGuardado,
            'config' => [
                'contenido' => $contenido,
                'puedeEditar' => $this->puedeEditar,
                'existePlano' => $this->existePlano,
                'archivo' => 'plano-'.$this->pedido->codigo.'.png',
                'titulo' => 'Plano del evento · '.$this->pedido->codigo,
                'subtitulo' => collect([
                    $this->pedido->cliente,
                    $this->pedido->evento,
                    'Salida '.$this->pedido->fechaSalidaFormateada(),
                ])->filter()->implode(' · '),
                'mensajeGuardado' => $mensajeGuardado,
            ],
        ]);
    }
}
