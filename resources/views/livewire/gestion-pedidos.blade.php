<div>
    @php
        $usuario = auth()->user();
    @endphp

    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Operación</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Pedidos</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-600">
                Reservas por intervalo de fechas. La disponibilidad considera el pico de demanda de cada día: un equipo que se devuelve el día D puede volver a salir ese mismo día.
            </p>
        </div>

        @can('create', App\Models\Pedido::class)
            <button type="button" wire:click="abrirCrear" class="btn-primario shrink-0">
                <x-icono name="mas" class="h-5 w-5" />
                Nuevo pedido
            </button>
        @endcan
    </div>

    {{-- Estadísticas --}}
    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Resumen de pedidos">
        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                <x-icono name="pedidos" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Total</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['total'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200">
                <x-icono name="lapiz" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Borradores</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['borrador'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                <x-icono name="check-circulo" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Confirmados</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['confirmado'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-inset ring-violet-100">
                <x-icono name="caja" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Preparados</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['preparado'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-200">
                <x-icono name="reloj" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">En evento</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['en_evento'] }}</p>
            </div>
        </article>
    </section>

    {{-- Mensajes --}}
    @if (session('exito'))
        <div class="mt-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800" role="status">
            <x-icono name="check-circulo" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
            <p>{{ session('exito') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="mt-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800" role="alert">
            <x-icono name="alerta" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
            <p>{{ session('error') }}</p>
        </div>
    @endif

    {{-- Listado --}}
    <section class="tarjeta mt-6 overflow-hidden" aria-label="Listado de pedidos">
        <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink-950">Listado de pedidos</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $pedidos->total() }} {{ $pedidos->total() === 1 ? 'resultado' : 'resultados' }}</p>
                    </div>
                    @if ($hayFiltros)
                        <button type="button" wire:click="limpiarFiltros" class="btn-fantasma text-xs">
                            <x-icono name="x" class="h-4 w-4" />
                            Limpiar filtros
                        </button>
                    @endif
                </div>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12">
                    <div class="relative xl:col-span-4">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <x-icono name="buscar" class="h-5 w-5" />
                        </span>
                        <input type="search" wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por código, cliente, evento o lugar…"
                               class="campo pl-10" aria-label="Buscar pedidos">
                    </div>

                    <div class="xl:col-span-2">
                        <select wire:model.live="filtroEstado" class="campo" aria-label="Filtrar por estado">
                            <option value="">Todos los estados</option>
                            @foreach (App\Enums\EstadoPedido::cases() as $estado)
                                <option value="{{ $estado->value }}">{{ $estado->etiqueta() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="xl:col-span-2">
                        <input type="date" wire:model.live="filtroDesde" class="campo" aria-label="Salida desde">
                    </div>

                    <div class="xl:col-span-2">
                        <input type="date" wire:model.live="filtroHasta" class="campo" aria-label="Salida hasta">
                    </div>

                    <div class="flex items-center text-xs text-slate-500 xl:col-span-2">
                        Filtro de fechas sobre la salida del pedido.
                    </div>
                </div>
            </div>
        </div>

        @if ($pedidos->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-arena-100 text-slate-400">
                    <x-icono name="pedidos" class="h-7 w-7" />
                </span>
                <p class="mt-4 font-display text-lg font-semibold text-ink-950">No hay pedidos para mostrar</p>
                <p class="mt-1 max-w-md text-sm text-slate-500">
                    {{ $hayFiltros ? 'Probá con otros filtros o limpiá la búsqueda.' : 'Todavía no se cargó ningún pedido.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-arena-200 bg-arena-50/70 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-3 sm:px-6">Pedido</th>
                            <th class="px-4 py-3">Cliente / Evento</th>
                            <th class="px-4 py-3">Fechas</th>
                            <th class="px-4 py-3 text-center">Equipos</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-5 py-3 text-right sm:px-6">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-arena-200">
                        @foreach ($pedidos as $pedido)
                            <tr class="align-top transition hover:bg-arena-50/60" wire:key="pedido-{{ $pedido->id }}">
                                <td class="px-5 py-4 sm:px-6">
                                    <p class="font-mono text-xs font-semibold text-ink-950">{{ $pedido->codigo }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $pedido->usuario?->name ?? 'Sistema' }}
                                    </p>
                                </td>
                                <td class="max-w-[260px] px-4 py-4">
                                    <p class="font-semibold text-ink-950">{{ $pedido->cliente }}</p>
                                    @if ($pedido->evento)
                                        <p class="mt-0.5 text-xs text-slate-600">{{ $pedido->evento }}</p>
                                    @endif
                                    @if ($pedido->lugar)
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $pedido->lugar }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <p class="font-medium text-slate-800">{{ $pedido->fechaSalidaFormateada() }} → {{ $pedido->fechaDevolucionFormateada() }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $pedido->duracionEnDias() }} {{ $pedido->duracionEnDias() === 1 ? 'día' : 'días' }}</p>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-lg bg-arena-100 px-2 py-1 font-display text-sm font-semibold text-ink-950">
                                        {{ $pedido->items_count }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="badge {{ $pedido->estado->clases() }}">{{ $pedido->estado->etiqueta() }}</span>
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <button type="button" wire:click="abrirDetalle({{ $pedido->id }})"
                                                class="btn-fantasma px-2.5 py-1.5 text-xs" title="Ver detalle">
                                            <x-icono name="ojo" class="h-4 w-4" />
                                            Ver
                                        </button>

                                        @if ($usuario->can('update', $pedido) && $pedido->estado->esEditable())
                                            <button type="button" wire:click="abrirEditar({{ $pedido->id }})"
                                                    class="btn-fantasma px-2.5 py-1.5 text-xs" title="Editar pedido">
                                                <x-icono name="lapiz" class="h-4 w-4" />
                                            </button>
                                        @endif

                                        @if ($usuario->can('confirmar', $pedido) && $pedido->estado === App\Enums\EstadoPedido::Borrador)
                                            <button type="button" wire:click="pedirAccion({{ $pedido->id }}, 'confirmar')"
                                                    class="btn-fantasma px-2.5 py-1.5 text-xs text-sky-700" title="Confirmar reserva">
                                                Confirmar
                                            </button>
                                        @endif

                                        @if ($usuario->can('preparar', $pedido) && $pedido->estado === App\Enums\EstadoPedido::Confirmado)
                                            <button type="button" wire:click="preparar({{ $pedido->id }})"
                                                    class="btn-fantasma px-2.5 py-1.5 text-xs text-violet-700" title="Marcar como preparado">
                                                Preparar
                                            </button>
                                        @endif

                                        @if ($usuario->can('despachar', $pedido) && $pedido->estado === App\Enums\EstadoPedido::Preparado)
                                            <button type="button" wire:click="despachar({{ $pedido->id }})"
                                                    class="btn-fantasma px-2.5 py-1.5 text-xs text-brand-700" title="Despachar pedido">
                                                Despachar
                                            </button>
                                        @endif

                                        @if ($usuario->can('cancelar', $pedido) && $pedido->estado->esCancelable())
                                            <button type="button" wire:click="pedirAccion({{ $pedido->id }}, 'cancelar')"
                                                    class="btn-fantasma px-2.5 py-1.5 text-xs text-rose-600" title="Cancelar pedido">
                                                Cancelar
                                            </button>
                                        @endif

                                        @if ($usuario->can('viewAny', App\Models\PlanoEvento::class))
                                            <a href="{{ route('pedidos.plano', $pedido) }}"
                                               class="btn-fantasma px-2.5 py-1.5 text-xs" title="Plano del evento">
                                                <x-icono name="plano" class="h-4 w-4" />
                                            </a>
                                        @endif

                                        @if ($usuario->can('imprimir', $pedido))
                                            <a href="{{ route('pedidos.hoja-de-armado', $pedido) }}" target="_blank" rel="noopener"
                                               class="btn-fantasma px-2.5 py-1.5 text-xs" title="Hoja de armado">
                                                <x-icono name="imprimir" class="h-4 w-4" />
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-arena-200 px-5 py-3 sm:px-6">
                {{ $pedidos->links() }}
            </div>
        @endif
    </section>

    {{-- Modal de alta / edición --}}
    @if ($modalAbierto)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-pedido"
             x-data x-on:keydown.escape.window="$wire.cerrarModal()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarModal" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Pedidos</p>
                        <h2 id="titulo-modal-pedido" class="mt-1 font-display text-xl font-semibold text-ink-950">
                            {{ $pedidoId ? 'Editar pedido' : 'Nuevo pedido' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            El pedido se guarda en borrador y no reserva stock hasta que se confirme.
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarModal"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardar" class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5 sm:px-6">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="pedido-cliente" class="etiqueta">Cliente</label>
                                <input id="pedido-cliente" type="text" wire:model="cliente" required maxlength="160"
                                       autocomplete="off" placeholder="Nombre de la empresa, institución o persona"
                                       @class(['campo', 'campo-error' => $errors->has('cliente')])>
                                @error('cliente')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="pedido-evento" class="etiqueta">Evento <span class="font-normal text-slate-400">(opcional)</span></label>
                                <input id="pedido-evento" type="text" wire:model="evento" maxlength="160"
                                       placeholder="Congreso, gala, conferencia…"
                                       @class(['campo', 'campo-error' => $errors->has('evento')])>
                                @error('evento')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="pedido-lugar" class="etiqueta">Lugar <span class="font-normal text-slate-400">(opcional)</span></label>
                                <input id="pedido-lugar" type="text" wire:model="lugar" maxlength="160"
                                       placeholder="Salón, teatro o dirección"
                                       @class(['campo', 'campo-error' => $errors->has('lugar')])>
                                @error('lugar')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="pedido-contacto" class="etiqueta">Contacto <span class="font-normal text-slate-400">(opcional)</span></label>
                                <input id="pedido-contacto" type="text" wire:model="contacto" maxlength="160"
                                       placeholder="Nombre y teléfono"
                                       @class(['campo', 'campo-error' => $errors->has('contacto')])>
                                @error('contacto')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="pedido-salida" class="etiqueta">Fecha de salida</label>
                                    <input id="pedido-salida" type="date" wire:model.live="fechaSalida" required
                                           @class(['campo', 'campo-error' => $errors->has('fechaSalida')])>
                                    @error('fechaSalida')
                                        <p class="error-campo">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="pedido-devolucion" class="etiqueta">Fecha de devolución</label>
                                    <input id="pedido-devolucion" type="date" wire:model.live="fechaDevolucion" required
                                           @class(['campo', 'campo-error' => $errors->has('fechaDevolucion')])>
                                    @error('fechaDevolucion')
                                        <p class="error-campo">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="pedido-notas" class="etiqueta">Notas <span class="font-normal text-slate-400">(opcional)</span></label>
                                <textarea id="pedido-notas" wire:model="notas" rows="2" maxlength="2000"
                                          placeholder="Indicaciones de montaje, horarios o accesorios"
                                          @class(['campo resize-none', 'campo-error' => $errors->has('notas')])></textarea>
                                @error('notas')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="rounded-2xl border border-arena-200 bg-arena-50/70 p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-ink-950">Equipos del pedido</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                        Disponibilidad calculada para el intervalo elegido, descontando reservas confirmadas y equipos en evento.
                                    </p>
                                </div>
                                <button type="button" wire:click="agregarItem" class="btn-secundario min-h-9 px-3 py-1.5 text-xs">
                                    <x-icono name="mas" class="h-4 w-4" />
                                    Agregar equipo
                                </button>
                            </div>

                            @error('items')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror

                            <div class="mt-4 space-y-3">
                                @foreach ($items as $filaId => $fila)
                                    <div wire:key="fila-{{ $filaId }}" class="rounded-xl border border-arena-200 bg-white p-3 sm:p-4">
                                        <div class="grid gap-3 sm:grid-cols-12 sm:items-end">
                                            <div class="sm:col-span-7">
                                                <label for="item-producto-{{ $filaId }}" class="etiqueta">Equipo</label>
                                                <select id="item-producto-{{ $filaId }}" wire:model.live="items.{{ $filaId }}.productoId"
                                                        @class(['campo', 'campo-error' => $errors->has("items.{$filaId}.productoId")])>
                                                    <option value="">Seleccioná un equipo</option>
                                                    @foreach ($productos as $producto)
                                                        <option value="{{ $producto->id }}">{{ $producto->codigo }} · {{ $producto->nombre }}</option>
                                                    @endforeach
                                                </select>
                                                @error("items.{$filaId}.productoId")
                                                    <p class="error-campo">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div class="sm:col-span-2">
                                                <label for="item-cantidad-{{ $filaId }}" class="etiqueta">Cantidad</label>
                                                <input id="item-cantidad-{{ $filaId }}" type="number" wire:model="items.{{ $filaId }}.cantidad"
                                                       min="1" max="100000" step="1" inputmode="numeric"
                                                       @class(['campo', 'campo-error' => $errors->has("items.{$filaId}.cantidad")])>
                                            </div>

                                            <div class="flex items-end justify-between gap-3 sm:col-span-3">
                                                @if (isset($disponibilidades[$filaId]))
                                                    <div class="min-w-0 flex-1">
                                                        <p class="text-[11px] font-medium uppercase tracking-[0.08em] text-slate-500">Disponible</p>
                                                        <p @class([
                                                            'mt-0.5 font-display text-lg font-bold leading-none',
                                                            'text-emerald-700' => $disponibilidades[$filaId]['disponible'] > 0,
                                                            'text-rose-600' => $disponibilidades[$filaId]['disponible'] === 0,
                                                        ])>
                                                            {{ $disponibilidades[$filaId]['disponible'] }}
                                                        </p>
                                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                                            Físico {{ $disponibilidades[$filaId]['disponible_fisico'] }}
                                                            · Apartado {{ $disponibilidades[$filaId]['apartado'] }}
                                                            · Pico {{ $disponibilidades[$filaId]['pico_intervalo'] }}
                                                        </p>
                                                    </div>
                                                @else
                                                    <p class="flex-1 text-xs text-slate-400">Elegí equipo y fechas para ver el disponible.</p>
                                                @endif

                                                <button type="button" wire:click="quitarItem({{ $filaId }})"
                                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                        aria-label="Quitar equipo">
                                                    <x-icono name="basura" class="h-4 w-4" />
                                                </button>
                                            </div>
                                        </div>

                                        @error("items.{$filaId}.cantidad")
                                            <p class="error-campo">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-arena-200 bg-arena-50/60 px-5 py-4 sm:px-6">
                        <button type="button" wire:click="cerrarModal" class="btn-secundario">Cancelar</button>
                        <button type="submit" class="btn-primario" wire:loading.attr="disabled" wire:target="guardar">
                            <x-icono name="check" class="h-5 w-5" />
                            {{ $pedidoId ? 'Guardar cambios' : 'Crear pedido' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal de detalle --}}
    @if ($detallePedido)
        <div class="fixed inset-0 z-[55] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-detalle-pedido"
             x-data x-on:keydown.escape.window="$wire.cerrarDetalle()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarDetalle" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-xs font-semibold text-brand-700">{{ $detallePedido->codigo }}</p>
                            <span class="badge {{ $detallePedido->estado->clases() }}">{{ $detallePedido->estado->etiqueta() }}</span>
                        </div>
                        <h2 id="titulo-detalle-pedido" class="mt-2 font-display text-xl font-semibold text-ink-950">
                            {{ $detallePedido->cliente }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $detallePedido->estado->descripcion() }}</p>
                    </div>
                    <button type="button" wire:click="cerrarDetalle"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950"
                            aria-label="Cerrar detalle">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                    <dl class="grid gap-4 rounded-2xl border border-arena-200 bg-arena-50/70 p-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Fechas</dt>
                            <dd class="mt-1 text-sm font-medium text-ink-950">
                                {{ $detallePedido->fechaSalidaFormateada() }} → {{ $detallePedido->fechaDevolucionFormateada() }}
                                <span class="font-normal text-slate-500">({{ $detallePedido->duracionEnDias() }} {{ $detallePedido->duracionEnDias() === 1 ? 'día' : 'días' }})</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Evento</dt>
                            <dd class="mt-1 text-sm font-medium text-ink-950">{{ $detallePedido->evento ?: 'Sin nombre' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Lugar</dt>
                            <dd class="mt-1 text-sm text-slate-700">{{ $detallePedido->lugar ?: 'Sin especificar' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Contacto</dt>
                            <dd class="mt-1 text-sm text-slate-700">{{ $detallePedido->contacto ?: 'Sin especificar' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Creado por</dt>
                            <dd class="mt-1 text-sm text-slate-700">{{ $detallePedido->usuario?->name ?? 'Sistema' }}</dd>
                        </div>
                        @if ($detallePedido->notas)
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Notas</dt>
                                <dd class="mt-1 text-sm text-slate-700">{{ $detallePedido->notas }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div>
                        <h3 class="font-display text-sm font-semibold text-ink-950">Equipos ({{ $detallePedido->totalUnidades() }} unidades)</h3>
                        <div class="mt-3 overflow-hidden rounded-2xl border border-arena-200">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-arena-50 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Código</th>
                                        <th class="px-4 py-2.5">Equipo</th>
                                        <th class="px-4 py-2.5 text-right">Cantidad</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-arena-200">
                                    @foreach ($detallePedido->items as $item)
                                        <tr>
                                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-600">{{ $item->producto?->codigo }}</td>
                                            <td class="px-4 py-3 text-slate-800">
                                                {{ $item->producto?->nombre }}
                                                <span class="block text-xs text-slate-400">{{ $item->producto?->categoria?->nombre }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right font-display font-semibold text-ink-950">{{ $item->cantidad }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-arena-200 bg-arena-50/60 px-5 py-4 sm:px-6">
                    @if ($usuario->can('viewAny', App\Models\PlanoEvento::class))
                        <a href="{{ route('pedidos.plano', $detallePedido) }}" class="btn-secundario">
                            <x-icono name="plano" class="h-4 w-4" />
                            Plano del evento
                        </a>
                    @endif

                    @if ($usuario->can('imprimir', $detallePedido))
                        <a href="{{ route('pedidos.hoja-de-armado', $detallePedido) }}" target="_blank" rel="noopener" class="btn-secundario">
                            <x-icono name="imprimir" class="h-4 w-4" />
                            Hoja de armado
                        </a>
                    @endif

                    @if ($usuario->can('update', $detallePedido) && $detallePedido->estado->esEditable())
                        <button type="button" wire:click="abrirEditar({{ $detallePedido->id }})" class="btn-secundario">
                            <x-icono name="lapiz" class="h-4 w-4" />
                            Editar
                        </button>
                    @endif

                    @if ($usuario->can('confirmar', $detallePedido) && $detallePedido->estado === App\Enums\EstadoPedido::Borrador)
                        <button type="button" wire:click="pedirAccion({{ $detallePedido->id }}, 'confirmar')" class="btn-primario">
                            Confirmar pedido
                        </button>
                    @endif

                    @if ($usuario->can('preparar', $detallePedido) && $detallePedido->estado === App\Enums\EstadoPedido::Confirmado)
                        <button type="button" wire:click="preparar({{ $detallePedido->id }})" class="btn-primario">
                            Marcar preparado
                        </button>
                    @endif

                    @if ($usuario->can('despachar', $detallePedido) && $detallePedido->estado === App\Enums\EstadoPedido::Preparado)
                        <button type="button" wire:click="despachar({{ $detallePedido->id }})" class="btn-primario">
                            Despachar
                        </button>
                    @endif

                    @if ($usuario->can('cancelar', $detallePedido) && $detallePedido->estado->esCancelable())
                        <button type="button" wire:click="pedirAccion({{ $detallePedido->id }}, 'cancelar')" class="btn-peligro">
                            Cancelar pedido
                        </button>
                    @endif

                    <button type="button" wire:click="cerrarDetalle" class="btn-fantasma">Cerrar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal de confirmación de acción --}}
    @if ($pedidoAccion)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-accion-pedido"
             x-data x-on:keydown.escape.window="$wire.cerrarAccion()">
            <div class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm" wire:click="cerrarAccion" aria-hidden="true"></div>

            <div class="relative z-10 w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <span @class([
                    'flex h-12 w-12 items-center justify-center rounded-2xl',
                    'bg-sky-50 text-sky-600' => $accionTipo === 'confirmar',
                    'bg-rose-50 text-rose-600' => $accionTipo === 'cancelar',
                ])>
                    <x-icono name="alerta" class="h-6 w-6" />
                </span>

                <h2 id="titulo-accion-pedido" class="mt-4 font-display text-xl font-semibold text-ink-950">
                    {{ $accionTipo === 'confirmar' ? 'Confirmar pedido' : 'Cancelar pedido' }}
                </h2>

                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    @if ($accionTipo === 'confirmar')
                        Al confirmar <strong class="font-semibold text-ink-950">{{ $pedidoAccion->codigo }}</strong> se verifica nuevamente la disponibilidad y las unidades quedan reservadas para el intervalo del evento.
                    @else
                        ¿Cancelar <strong class="font-semibold text-ink-950">{{ $pedidoAccion->codigo }}</strong>? El pedido dejará de ocupar stock y no podrá editarse después.
                    @endif
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="cerrarAccion" class="btn-secundario">Volver</button>
                    <button type="button" wire:click="ejecutarAccion"
                            @class(['btn-primario' => $accionTipo === 'confirmar', 'btn-peligro' => $accionTipo === 'cancelar'])>
                        {{ $accionTipo === 'confirmar' ? 'Confirmar' : 'Sí, cancelar' }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
