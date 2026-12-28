<div>
    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Operación</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Planos de eventos</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-600">
                Armá el plano de cada evento sobre un lienzo táctil: ubicá el escenario, las pantallas, el sonido, las mesas y las zonas.
                El plano se guarda en formato JSON y se puede exportar en PNG o imprimir con la marca Displaysur.
            </p>
        </div>

        <a href="{{ route('pedidos.index') }}" class="btn-secundario shrink-0">
            <x-icono name="pedidos" class="h-5 w-5" />
            Ir a Pedidos
        </a>
    </div>

    {{-- Estadísticas --}}
    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen de planos">
        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                <x-icono name="pedidos" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Pedidos</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['total'] }}</p>
                <p class="mt-1 text-xs text-slate-500">eventos registrados</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                <x-icono name="check-circulo" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Con plano</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['con_plano'] }}</p>
                <p class="mt-1 text-xs text-slate-500">listos para exportar e imprimir</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100">
                <x-icono name="reloj" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Sin plano</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['sin_plano'] }}</p>
                <p class="mt-1 text-xs text-slate-500">pendientes de armar</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                <x-icono name="plano" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Elementos dibujados</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['elementos'] }}</p>
                <p class="mt-1 text-xs text-slate-500">en {{ $estadisticas['con_plano'] }} {{ $estadisticas['con_plano'] === 1 ? 'plano' : 'planos' }}</p>
            </div>
        </article>
    </section>

    {{-- Listado --}}
    <section class="tarjeta mt-6 overflow-hidden" aria-label="Listado de planos">
        <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink-950">Planos por pedido</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $pedidos->total() }} {{ $pedidos->total() === 1 ? 'resultado' : 'resultados' }}</p>
                    </div>
                    @if ($hayFiltros)
                        <button type="button" wire:click="limpiarFiltros" class="btn-fantasma text-xs">
                            <x-icono name="x" class="h-4 w-4" />
                            Limpiar filtros
                        </button>
                    @endif
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="relative sm:col-span-2">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <x-icono name="buscar" class="h-5 w-5" />
                        </span>
                        <input type="search" wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por código, cliente, evento o lugar…"
                               class="campo pl-10" aria-label="Buscar planos">
                    </div>

                    <div>
                        <select wire:model.live="filtroPlano" class="campo" aria-label="Filtrar por estado del plano">
                            <option value="todos">Todos los pedidos</option>
                            <option value="con">Con plano</option>
                            <option value="sin">Sin plano</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        @if ($pedidos->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-arena-100 text-slate-400">
                    <x-icono name="plano" class="h-7 w-7" />
                </span>
                <p class="mt-4 font-display text-lg font-semibold text-ink-950">No hay pedidos para mostrar</p>
                <p class="mt-1 max-w-md text-sm text-slate-500">
                    {{ $hayFiltros ? 'Probá con otros filtros o limpiá la búsqueda.' : 'Cuando registres un pedido, vas a poder armar su plano desde acá.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-arena-200 bg-arena-50/70 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-3 sm:px-6">Pedido</th>
                            <th class="px-4 py-3">Cliente / Evento</th>
                            <th class="px-4 py-3">Salida → Devolución</th>
                            <th class="px-4 py-3">Plano</th>
                            <th class="px-4 py-3">Última edición</th>
                            <th class="px-5 py-3 text-right sm:px-6">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-arena-200">
                        @foreach ($pedidos as $pedido)
                            @php
                                $plano = $pedido->plano;
                            @endphp
                            <tr class="align-top transition hover:bg-arena-50/60" wire:key="plano-pedido-{{ $pedido->id }}">
                                <td class="px-5 py-4 sm:px-6">
                                    <p class="font-mono text-xs font-semibold text-ink-950">{{ $pedido->codigo }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $pedido->usuario?->name ?? 'Sistema' }}</p>
                                    <span class="badge mt-1.5 {{ $pedido->estado->clases() }}">{{ $pedido->estado->etiqueta() }}</span>
                                </td>
                                <td class="max-w-[250px] px-4 py-4">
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
                                <td class="px-4 py-4">
                                    @if ($plano !== null)
                                        <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                            <x-icono name="plano" class="h-3.5 w-3.5" />
                                            Con plano
                                        </span>
                                        <p class="mt-1.5 text-xs font-medium text-slate-700">
                                            {{ $plano->totalElementos() }} {{ $plano->totalElementos() === 1 ? 'elemento' : 'elementos' }}
                                        </p>
                                    @else
                                        <span class="badge bg-arena-100 text-slate-600 ring-1 ring-inset ring-arena-300">
                                            <x-icono name="plano" class="h-3.5 w-3.5" />
                                            Sin plano
                                        </span>
                                        <p class="mt-1.5 text-xs text-slate-400">Todavía no se armó.</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if ($plano !== null)
                                        <p class="text-xs font-medium text-slate-700">{{ $plano->updated_at?->format('d/m/Y H:i') }} h</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $plano->usuario?->name ?? 'Sistema' }}</p>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($puedeEditar)
                                            <a href="{{ route('pedidos.plano', $pedido) }}"
                                               class="btn-primario min-h-9 px-3 py-1.5 text-xs"
                                               title="{{ $plano !== null ? 'Editar plano del evento' : 'Crear plano del evento' }}">
                                                <x-icono :name="$plano !== null ? 'lapiz' : 'mas'" class="h-4 w-4" />
                                                {{ $plano !== null ? 'Editar plano' : 'Crear plano' }}
                                            </a>
                                        @elseif ($plano !== null)
                                            <a href="{{ route('pedidos.plano', $pedido) }}"
                                               class="btn-secundario min-h-9 px-3 py-1.5 text-xs"
                                               title="Ver plano del evento">
                                                <x-icono name="ojo" class="h-4 w-4" />
                                                Ver plano
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs text-slate-400" title="Solo el Administrador puede crear planos">
                                                <x-icono name="candado" class="h-3.5 w-3.5" />
                                                Solo consulta
                                            </span>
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
</div>
