<div x-data="editorPlano({{ Illuminate\Support\Js::from($config) }})"
     x-on:plano-guardado.window="alGuardar($event.detail)"
     x-on:plano-error.window="alError($event.detail)"
     class="space-y-4">

    {{-- ============================================================== --}}
    {{-- Encabezado                                                     --}}
    {{-- ============================================================== --}}
    <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
        <div class="min-w-0">
            <nav class="flex items-center gap-1.5 text-xs font-medium text-slate-500" aria-label="Migas de pan">
                <a href="{{ route('planos.index') }}" class="transition hover:text-brand-700">Planos</a>
                <span aria-hidden="true">/</span>
                <span class="font-mono font-semibold text-ink-950">{{ $pedido->codigo }}</span>
            </nav>

            <h1 class="mt-2 font-display text-2xl font-bold tracking-tight text-ink-950 sm:text-3xl">
                Plano del evento
            </h1>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">
                <span class="font-semibold text-ink-900">{{ $pedido->cliente }}</span>
                @if ($pedido->evento)
                    <span class="text-slate-400"> · </span>{{ $pedido->evento }}
                @endif
                <span class="text-slate-400"> · </span>Salida {{ $pedido->fechaSalidaFormateada() }}
            </p>
        </div>

        <div class="flex flex-col gap-2.5 xl:items-end">
            <div class="flex flex-wrap items-center gap-2">
                @if (! $puedeEditar)
                    <span class="badge bg-arena-100 text-slate-600 ring-1 ring-inset ring-arena-300">
                        <x-icono name="candado" class="h-3.5 w-3.5" />
                        Solo lectura
                    </span>
                @endif

                @if ($existePlano || $puedeEditar)
                    <span class="badge bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200" x-show="sucio" x-cloak>
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span x-text="existePlano ? 'Cambios sin guardar' : 'Plano nuevo sin guardar'">Cambios sin guardar</span>
                    </span>
                    <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200" x-show="!sucio" x-cloak>
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ $mensajeGuardado }}
                    </span>
                @endif
            </div>

            @if ($existePlano || $puedeEditar)
                <div class="flex flex-wrap items-center gap-2">
                    @if ($puedeEditar)
                        <button type="button" x-on:click="guardar()" x-bind:disabled="guardando || !sucio"
                                class="btn-primario" title="Guardar plano (Ctrl+S)">
                            <x-icono name="check" class="h-5 w-5" x-show="!guardando" />
                            <svg x-show="guardando" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                            <span x-text="guardando ? 'Guardando…' : 'Guardar plano'">Guardar plano</span>
                        </button>
                    @endif

                    <button type="button" x-on:click="exportarPng()" x-bind:disabled="exportando" class="btn-secundario">
                        <x-icono name="descargar" class="h-5 w-5" />
                        <span x-text="exportando ? 'Exportando…' : 'Exportar PNG'">Exportar PNG</span>
                    </button>

                    <button type="button" x-on:click="imprimir()" class="btn-secundario">
                        <x-icono name="imprimir" class="h-5 w-5" />
                        Imprimir
                    </button>
                </div>
            @endif
        </div>
    </div>

    @if (! $existePlano && ! $puedeEditar)
        {{-- ============================================================== --}}
        {{-- Estado vacío para Depósito cuando el pedido no tiene plano      --}}
        {{-- ============================================================== --}}
        <section class="tarjeta flex flex-col items-center px-6 py-14 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-arena-100 text-slate-400">
                <x-icono name="plano" class="h-7 w-7" />
            </span>
            <h2 class="mt-4 font-display text-lg font-semibold text-ink-950">Este pedido todavía no tiene plano</h2>
            <p class="mt-1 max-w-lg text-sm leading-relaxed text-slate-500">
                Cuando un administrador cree y guarde el plano del evento, vas a poder consultarlo, exportarlo en PNG e imprimirlo desde acá.
            </p>
            <a href="{{ route('planos.index') }}" class="btn-secundario mt-5">
                <x-icono name="flecha-izquierda" class="h-4 w-4" />
                Volver a Planos
            </a>
        </section>
    @else
        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_330px] 2xl:grid-cols-[minmax(0,1fr)_370px]">
            {{-- ============================================================== --}}
            {{-- Columna principal: barra de herramientas + lienzo               --}}
            {{-- ============================================================== --}}
            <div class="min-w-0 space-y-3">
                <div class="tarjeta flex flex-wrap items-center gap-1.5 p-2" role="toolbar" aria-label="Herramientas del plano">
                    @if ($puedeEditar)
                        <button type="button" x-on:click="deshacer()" x-bind:disabled="!puedeDeshacer"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent"
                                title="Deshacer (Ctrl+Z)" aria-label="Deshacer">
                            <x-icono name="devoluciones" class="h-5 w-5" />
                        </button>
                        <button type="button" x-on:click="rehacer()" x-bind:disabled="!puedeRehacer"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent"
                                title="Rehacer (Ctrl+Shift+Z)" aria-label="Rehacer">
                            <x-icono name="rehacer" class="h-5 w-5" />
                        </button>

                        <span class="mx-1 hidden h-6 w-px bg-arena-200 sm:block" aria-hidden="true"></span>

                        <button type="button" x-on:click="duplicarSeleccionado()" x-bind:disabled="!seleccionActual"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent"
                                title="Duplicar seleccionado (Ctrl+D)" aria-label="Duplicar seleccionado">
                            <x-icono name="duplicar" class="h-5 w-5" />
                        </button>
                        <button type="button" x-on:click="subirCapa()" x-bind:disabled="!seleccionActual || !puedeSubir"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent"
                                title="Traer adelante" aria-label="Traer adelante">
                            <x-icono name="subir" class="h-5 w-5" />
                        </button>
                        <button type="button" x-on:click="bajarCapa()" x-bind:disabled="!seleccionActual || !puedeBajar"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent"
                                title="Enviar atrás" aria-label="Enviar atrás">
                            <x-icono name="bajar" class="h-5 w-5" />
                        </button>
                        <button type="button" x-on:click="eliminarSeleccionado()" x-bind:disabled="!seleccionActual"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent"
                                title="Eliminar seleccionado (Supr)" aria-label="Eliminar seleccionado">
                            <x-icono name="basura" class="h-5 w-5" />
                        </button>

                        <span class="mx-1 hidden h-6 w-px bg-arena-200 sm:block" aria-hidden="true"></span>

                        <button type="button" x-on:click="iman = !iman" x-bind:aria-pressed="iman ? 'true' : 'false'"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border px-2.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                x-bind:class="iman ? 'border-brand-200 bg-brand-50 text-brand-700' : 'border-transparent text-slate-500 hover:bg-arena-100 hover:text-ink-950'"
                                title="Imán a grilla y guías de alineación">
                            <x-icono name="iman" class="h-5 w-5" />
                            <span class="hidden sm:inline">Imán</span>
                        </button>

                        <span class="mx-1 hidden h-6 w-px bg-arena-200 sm:block" aria-hidden="true"></span>
                    @endif

                    <button type="button" x-on:click="alejar()"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            title="Alejar" aria-label="Alejar">
                        <x-icono name="reducir" class="h-5 w-5" />
                    </button>
                    <span class="min-w-[3.25rem] text-center text-xs font-semibold tabular-nums text-slate-600" x-text="zoomPorcentaje" aria-live="polite">100%</span>
                    <button type="button" x-on:click="acercar()"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            title="Acercar" aria-label="Acercar">
                        <x-icono name="mas" class="h-5 w-5" />
                    </button>
                    <button type="button" x-on:click="restablecerVista()"
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl px-2.5 text-xs font-semibold text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            title="Ajustar el plano a la pantalla">
                        <x-icono name="centrar" class="h-5 w-5" />
                        <span class="hidden sm:inline">Ajustar</span>
                    </button>

                    <div class="ml-auto flex items-center gap-2 pr-1 text-[11px] font-medium text-slate-500">
                        <span class="hidden md:inline" x-text="estado.escenario.ancho + ' × ' + estado.escenario.alto + ' px'"></span>
                        <span class="rounded-md bg-arena-100 px-1.5 py-0.5 font-semibold text-slate-600"
                              x-text="estado.elementos.length + (estado.elementos.length === 1 ? ' elemento' : ' elementos')"></span>
                    </div>
                </div>

                <div class="tarjeta relative overflow-hidden">
                    <div wire:ignore class="relative">
                        <div x-ref="canvas"
                             class="plano-lienzo h-[480px] w-full bg-arena-200/80 sm:h-[560px] xl:h-[calc(100vh-280px)] xl:min-h-[500px] xl:max-h-[860px]"
                             role="application" aria-label="Lienzo del plano del evento"></div>

                        <div class="pointer-events-none absolute left-3 top-3 right-3 flex justify-start">
                            <p x-show="estado.elementos.length === 0" x-cloak
                               class="pointer-events-auto max-w-sm rounded-xl border border-arena-200 bg-white/95 px-4 py-3 text-xs leading-relaxed text-slate-600 shadow-lg backdrop-blur">
                                El plano está vacío.
                                @if ($puedeEditar)
                                    Agregá un elemento desde la paleta de la derecha para empezar a dibujar.
                                @else
                                    Todavía no se agregaron elementos a este plano.
                                @endif
                            </p>
                        </div>

                        <div class="pointer-events-none absolute inset-x-3 bottom-3 flex justify-start">
                            <p class="max-w-2xl rounded-xl bg-ink-950/85 px-3 py-2 text-[11px] font-medium leading-relaxed text-white/90 shadow-lg backdrop-blur">
                                @if ($puedeEditar)
                                    Arrastrá los elementos para moverlos · Usá las anclas para redimensionar y rotar · Rueda del mouse o pinza para acercar · Arrastrá el fondo para mover la vista.
                                @else
                                    Modo consulta: arrastrá el fondo para mover la vista, usá la rueda o pinza para acercar y seleccioná un elemento para ver su detalle.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============================================================== --}}
            {{-- Columna lateral: paleta, propiedades, escenario y elementos     --}}
            {{-- ============================================================== --}}
            <aside class="min-w-0 space-y-4" aria-label="Panel del plano">
                @if ($puedeEditar)
                    {{-- Paleta --}}
                    <section class="tarjeta p-4" aria-labelledby="titulo-paleta">
                        <div class="flex items-center justify-between gap-2">
                            <h2 id="titulo-paleta" class="font-display text-sm font-semibold text-ink-950">Agregar elemento</h2>
                            <span class="text-[11px] font-medium text-slate-400">Máx. 300</span>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-2 2xl:grid-cols-3">
                            @foreach (App\Services\PlanoService::ETIQUETAS as $tipo => $etiqueta)
                                <button type="button" x-on:click="agregarElemento('{{ $tipo }}')"
                                        x-bind:disabled="estado.elementos.length >= 300"
                                        class="flex min-h-11 items-center gap-2 rounded-xl border border-arena-200 bg-arena-50 px-2.5 py-2 text-left text-xs font-semibold text-ink-900 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50">
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-white shadow-sm ring-1 ring-inset ring-arena-200">
                                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ App\Services\PlanoService::COLORES[$tipo] }}"></span>
                                    </span>
                                    <span class="truncate">{{ $etiqueta }}</span>
                                </button>
                            @endforeach
                        </div>

                        <p class="mt-2.5 text-[11px] leading-relaxed text-slate-500">
                            Se agrega en el centro de la vista actual. Después podés moverlo, girarlo, redimensionarlo y cambiarle el color.
                        </p>
                    </section>
                @endif

                {{-- Propiedades del elemento seleccionado --}}
                <section class="tarjeta p-4" aria-labelledby="titulo-propiedades">
                    <h2 id="titulo-propiedades" class="font-display text-sm font-semibold text-ink-950">Propiedades</h2>

                    <template x-if="elementoSeleccionado">
                        <div class="mt-3 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex min-w-0 items-center gap-1.5 rounded-full bg-ink-950 px-2.5 py-1 text-[11px] font-semibold text-white">
                                    <span class="h-2 w-2 shrink-0 rounded-full" x-bind:style="'background-color: ' + elementoSeleccionado.color"></span>
                                    <span class="truncate" x-text="etiquetaTipo(elementoSeleccionado.tipo)"></span>
                                </span>
                                <span class="truncate font-mono text-[10px] text-slate-400" x-text="elementoSeleccionado.id"></span>
                            </div>

                            <div>
                                <label for="prop-nombre" class="etiqueta">Nombre</label>
                                <input id="prop-nombre" type="text" maxlength="80" autocomplete="off" class="campo"
                                       x-model="elementoSeleccionado.nombre"
                                       x-on:change="registrarHistorial()"
                                       x-bind:disabled="!puedeEditar">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="prop-x" class="etiqueta">Posición X</label>
                                    <input id="prop-x" type="number" step="any" class="campo"
                                           x-bind:value="Math.round(elementoSeleccionado.x * 100) / 100"
                                           x-on:change="fijarNumero('x', $event.target.value, -10000, 20000); $event.target.value = elementoSeleccionado.x"
                                           x-bind:disabled="!puedeEditar">
                                </div>
                                <div>
                                    <label for="prop-y" class="etiqueta">Posición Y</label>
                                    <input id="prop-y" type="number" step="any" class="campo"
                                           x-bind:value="Math.round(elementoSeleccionado.y * 100) / 100"
                                           x-on:change="fijarNumero('y', $event.target.value, -10000, 20000); $event.target.value = elementoSeleccionado.y"
                                           x-bind:disabled="!puedeEditar">
                                </div>
                                <div>
                                    <label for="prop-ancho" class="etiqueta">Ancho</label>
                                    <input id="prop-ancho" type="number" step="any" min="10" max="4000" class="campo"
                                           x-bind:value="Math.round(elementoSeleccionado.ancho * 100) / 100"
                                           x-on:change="fijarNumero('ancho', $event.target.value, 10, 4000); $event.target.value = elementoSeleccionado.ancho"
                                           x-bind:disabled="!puedeEditar">
                                </div>
                                <div>
                                    <label for="prop-alto" class="etiqueta">Alto</label>
                                    <input id="prop-alto" type="number" step="any" min="10" max="4000" class="campo"
                                           x-bind:value="Math.round(elementoSeleccionado.alto * 100) / 100"
                                           x-on:change="fijarNumero('alto', $event.target.value, 10, 4000); $event.target.value = elementoSeleccionado.alto"
                                           x-bind:disabled="!puedeEditar">
                                </div>
                                <div class="col-span-2">
                                    <label for="prop-rotacion" class="etiqueta">Rotación (°)</label>
                                    <input id="prop-rotacion" type="number" step="any" min="-360" max="360" class="campo"
                                           x-bind:value="Math.round(elementoSeleccionado.rotacion * 100) / 100"
                                           x-on:change="fijarNumero('rotacion', $event.target.value, -360, 360); $event.target.value = elementoSeleccionado.rotacion"
                                           x-bind:disabled="!puedeEditar">
                                </div>
                            </div>

                            <div>
                                <label for="prop-color" class="etiqueta">Color</label>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <input id="prop-color" type="color" class="campo-color"
                                           x-model="elementoSeleccionado.color"
                                           x-on:change="registrarHistorial()"
                                           x-bind:disabled="!puedeEditar">
                                    <span class="font-mono text-xs uppercase text-slate-500" x-text="elementoSeleccionado.color"></span>
                                    <div class="ml-auto flex items-center gap-1.5">
                                        <template x-for="tono in coloresRapidos" x-bind:key="tono">
                                            <button type="button"
                                                    class="h-5 w-5 rounded-full ring-1 ring-inset ring-black/10 transition hover:scale-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed"
                                                    x-bind:style="'background-color: ' + tono"
                                                    x-on:click="cambiarColor(tono)"
                                                    x-bind:disabled="!puedeEditar"
                                                    x-bind:title="'Usar color ' + tono"
                                                    x-bind:aria-label="'Usar color ' + tono"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="prop-notas" class="etiqueta">Notas <span class="font-normal text-slate-400">(opcional)</span></label>
                                <textarea id="prop-notas" rows="2" maxlength="300" class="campo resize-none"
                                          placeholder="Ej.: parlante sobre trípode, mesa para 6 personas…"
                                          x-model="elementoSeleccionado.notas"
                                          x-on:change="registrarHistorial()"
                                          x-bind:disabled="!puedeEditar"></textarea>
                            </div>

                            @if ($puedeEditar)
                                <div class="grid grid-cols-2 gap-2 border-t border-arena-200 pt-3">
                                    <button type="button" x-on:click="duplicarSeleccionado()" class="btn-secundario min-h-9 px-2.5 py-2 text-xs">
                                        <x-icono name="duplicar" class="h-4 w-4" />
                                        Duplicar
                                    </button>
                                    <button type="button" x-on:click="eliminarSeleccionado()" class="btn-secundario min-h-9 px-2.5 py-2 text-xs text-rose-600 hover:border-rose-300 hover:bg-rose-50">
                                        <x-icono name="basura" class="h-4 w-4" />
                                        Eliminar
                                    </button>
                                </div>
                            @endif
                        </div>
                    </template>

                    <template x-if="!elementoSeleccionado">
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">
                            @if ($puedeEditar)
                                Seleccioná un elemento en el plano o en la lista para editar su nombre, medidas, rotación, color y notas. Tocá el fondo del plano para deseleccionar.
                            @else
                                Seleccioná un elemento en el plano o en la lista para ver su nombre, medidas, rotación y notas.
                            @endif
                        </p>
                    </template>
                </section>

                {{-- Escenario --}}
                <section class="tarjeta p-4" aria-labelledby="titulo-escenario">
                    <h2 id="titulo-escenario" class="font-display text-sm font-semibold text-ink-950">Escenario</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Área de trabajo, fondo y grilla del plano.</p>

                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <label for="esc-ancho" class="etiqueta">Ancho (px)</label>
                            <input id="esc-ancho" type="number" min="800" max="4000" step="10" class="campo"
                                   x-bind:value="estado.escenario.ancho"
                                   x-on:change="fijarEscenario('ancho', $event.target.value); $event.target.value = estado.escenario.ancho"
                                   x-bind:disabled="!puedeEditar">
                        </div>
                        <div>
                            <label for="esc-alto" class="etiqueta">Alto (px)</label>
                            <input id="esc-alto" type="number" min="500" max="3000" step="10" class="campo"
                                   x-bind:value="estado.escenario.alto"
                                   x-on:change="fijarEscenario('alto', $event.target.value); $event.target.value = estado.escenario.alto"
                                   x-bind:disabled="!puedeEditar">
                        </div>
                        <div>
                            <label for="esc-grilla" class="etiqueta">Grilla (px)</label>
                            <select id="esc-grilla" class="campo"
                                    x-bind:value="String(estado.escenario.grilla)"
                                    x-on:change="fijarEscenario('grilla', $event.target.value); $event.target.value = String(estado.escenario.grilla)"
                                    x-bind:disabled="!puedeEditar">
                                <option value="10">10</option>
                                <option value="20">20</option>
                                <option value="25">25</option>
                                <option value="30">30</option>
                                <option value="40">40</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                        <div>
                            <label for="esc-fondo" class="etiqueta">Fondo</label>
                            <div class="flex items-center gap-2">
                                <input id="esc-fondo" type="color" class="campo-color"
                                       x-model="estado.escenario.fondo"
                                       x-on:change="registrarHistorial()"
                                       x-bind:disabled="!puedeEditar">
                                <span class="font-mono text-[11px] uppercase text-slate-500" x-text="estado.escenario.fondo"></span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Detalle de elementos --}}
                <section class="tarjeta p-4" aria-labelledby="titulo-elementos">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="titulo-elementos" class="font-display text-sm font-semibold text-ink-950">Elementos del plano</h2>
                        <span class="rounded-md bg-arena-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600" x-text="estado.elementos.length">0</span>
                    </div>
                    <p class="mt-0.5 text-[11px] text-slate-500">Los primeros de la lista se dibujan por encima del resto.</p>

                    <div class="mt-2.5 max-h-72 space-y-1 overflow-y-auto pr-1">
                        <template x-for="elemento in elementosLista" x-bind:key="elemento.id">
                            <button type="button" x-on:click="seleccionar(elemento.id)"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-2 py-1.5 text-left text-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                    x-bind:class="seleccionActual === elemento.id ? 'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-200' : 'text-slate-700 hover:bg-arena-50'">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full ring-1 ring-inset ring-black/10" x-bind:style="'background-color: ' + elemento.color"></span>
                                <span class="min-w-0 flex-1 truncate font-medium" x-text="elemento.nombre || etiquetaTipo(elemento.tipo)"></span>
                                <span class="shrink-0 text-[10px] text-slate-400" x-text="etiquetaTipo(elemento.tipo)"></span>
                            </button>
                        </template>
                    </div>

                    <template x-if="estado.elementos.length === 0">
                        <p class="mt-2.5 rounded-xl border border-dashed border-arena-300 px-3 py-4 text-center text-[11px] text-slate-500">
                            Todavía no hay elementos en el plano.
                        </p>
                    </template>
                </section>
            </aside>
        </div>
    @endif

    {{-- Aviso flotante (guardado / errores) --}}
    <div x-show="toast.visible" x-cloak x-transition.opacity.duration.150ms
         class="fixed bottom-5 right-5 z-[90] flex max-w-sm items-start gap-2.5 rounded-2xl px-4 py-3 text-sm font-medium text-white shadow-2xl"
         x-bind:class="toast.tipo === 'error' ? 'bg-rose-600' : 'bg-ink-950'"
         role="status" aria-live="polite">
        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" x-bind:class="toast.tipo === 'error' ? 'bg-rose-200' : 'bg-emerald-400'"></span>
        <span x-text="toast.mensaje"></span>
    </div>

    {{-- Hoja que se muestra solo al imprimir (generada como imagen desde el editor) --}}
    <div id="plano-impresion" aria-hidden="true">
        <template x-if="urlImpresion">
            <img x-bind:src="urlImpresion" alt="{{ 'Plano del evento ' . $pedido->codigo }}">
        </template>
    </div>
</div>
