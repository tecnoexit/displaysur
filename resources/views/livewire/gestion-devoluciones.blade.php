<div>
    @php
        $usuario = auth()->user();
    @endphp

    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Operación</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Devoluciones</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-600">
                Recibí los equipos que vuelven de un evento, registrá dañados o faltantes y resolvé traslados directos entre pedidos sin que pasen por el depósito.
            </p>
        </div>
    </div>

    {{-- Estadísticas --}}
    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Resumen de devoluciones">
        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                <x-icono name="devoluciones" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">En evento</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['en_evento'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100">
                <x-icono name="reloj" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Unidades pendientes</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['pendientes'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                <x-icono name="check-circulo" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Cerrados</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['cerrados'] }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100">
                <x-icono name="alerta" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Incidencias pendientes</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['incidencias_pendientes'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $estadisticas['incidencias_resueltas'] }} {{ $estadisticas['incidencias_resueltas'] === 1 ? 'resuelta' : 'resueltas' }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                <x-icono name="flecha-derecha" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Traslados directos</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['traslados'] }}</p>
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

    {{-- Pestañas --}}
    <div class="mt-6 flex flex-wrap items-center gap-2 border-b border-arena-200" role="tablist" aria-label="Secciones de devoluciones">
        <button type="button" role="tab"
                wire:click="cambiarPestana('devoluciones')"
                aria-selected="{{ $pestana === 'devoluciones' ? 'true' : 'false' }}"
                @class([
                    'inline-flex min-h-11 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400',
                    'border-brand-500 text-brand-700' => $pestana === 'devoluciones',
                    'border-transparent text-slate-500 hover:border-arena-300 hover:text-ink-950' => $pestana !== 'devoluciones',
                ])>
            <x-icono name="devoluciones" class="h-5 w-5" />
            Devoluciones
            <span class="rounded-md bg-arena-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600">{{ $estadisticas['en_evento'] }}</span>
        </button>

        @if ($puedeIncidencias)
            <button type="button" role="tab"
                    wire:click="cambiarPestana('incidencias')"
                    aria-selected="{{ $pestana === 'incidencias' ? 'true' : 'false' }}"
                    @class([
                        'inline-flex min-h-11 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400',
                        'border-brand-500 text-brand-700' => $pestana === 'incidencias',
                        'border-transparent text-slate-500 hover:border-arena-300 hover:text-ink-950' => $pestana !== 'incidencias',
                    ])>
                <x-icono name="alerta" class="h-5 w-5" />
                Incidencias
                <span @class([
                    'rounded-md px-1.5 py-0.5 text-[11px] font-semibold',
                    'bg-rose-50 text-rose-700' => $estadisticas['incidencias_pendientes'] > 0,
                    'bg-arena-100 text-slate-600' => $estadisticas['incidencias_pendientes'] === 0,
                ])>{{ $estadisticas['incidencias_pendientes'] }}</span>
            </button>
        @endif
    </div>

    {{-- ============================================================== --}}
    {{-- Pestaña Devoluciones                                          --}}
    {{-- ============================================================== --}}
    @if ($pestana === 'devoluciones')
        <section class="tarjeta mt-6 overflow-hidden" aria-label="Pedidos con devoluciones">
            <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display text-lg font-semibold text-ink-950">Pedidos en evento y cerrados</h2>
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
                                   class="campo pl-10" aria-label="Buscar pedidos">
                        </div>

                        <div>
                            <select wire:model.live="filtroEstado" class="campo" aria-label="Filtrar por estado">
                                <option value="">Todos los estados</option>
                                <option value="{{ App\Enums\EstadoPedido::EnEvento->value }}">En evento</option>
                                <option value="{{ App\Enums\EstadoPedido::Cerrado->value }}">Cerrados</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            @if ($pedidos->isEmpty())
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-arena-100 text-slate-400">
                        <x-icono name="devoluciones" class="h-7 w-7" />
                    </span>
                    <p class="mt-4 font-display text-lg font-semibold text-ink-950">No hay pedidos para mostrar</p>
                    <p class="mt-1 max-w-md text-sm text-slate-500">
                        {{ $hayFiltros ? 'Probá con otros filtros o limpiá la búsqueda.' : 'Cuando despaches un pedido, aparecerá acá para registrar su devolución.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-arena-200 bg-arena-50/70 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                                <th class="px-5 py-3 sm:px-6">Pedido</th>
                                <th class="px-4 py-3">Cliente / Evento</th>
                                <th class="px-4 py-3">Fechas</th>
                                <th class="px-4 py-3">Devolución</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-5 py-3 text-right sm:px-6">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-arena-200">
                            @foreach ($pedidos as $pedido)
                                @php
                                    $pendiente = $pedido->pendienteDeDevolucion();
                                    $enEvento = $pedido->estado === App\Enums\EstadoPedido::EnEvento;
                                    $puedeDevolver = $usuario->can('registrarDevolucion', $pedido) && $enEvento && $pendiente > 0;
                                    $puedeTrasladar = $usuario->can('registrarTraslado', $pedido) && $enEvento && $pendiente > 0;
                                @endphp
                                <tr class="align-top transition hover:bg-arena-50/60" wire:key="pedido-{{ $pedido->id }}">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="font-mono text-xs font-semibold text-ink-950">{{ $pedido->codigo }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $pedido->usuario?->name ?? 'Sistema' }}</p>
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
                                        @if ($enEvento)
                                            <p @class([
                                                'font-display text-lg font-bold leading-none',
                                                'text-brand-700' => $pendiente > 0,
                                                'text-emerald-700' => $pendiente === 0,
                                            ])>{{ $pendiente }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $pendiente === 1 ? 'unidad pendiente' : 'unidades pendientes' }}</p>
                                            <div class="mt-2 flex flex-wrap gap-1">
                                                @if ($pedido->unidadesDevueltas() > 0)
                                                    <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-medium text-emerald-700">{{ $pedido->unidadesDevueltas() }} dev.</span>
                                                @endif
                                                @if ($pedido->unidadesTransferidas() > 0)
                                                    <span class="rounded-md bg-sky-50 px-1.5 py-0.5 text-[11px] font-medium text-sky-700">{{ $pedido->unidadesTransferidas() }} transf.</span>
                                                @endif
                                                @if ($pedido->unidadesDanadas() > 0)
                                                    <span class="rounded-md bg-rose-50 px-1.5 py-0.5 text-[11px] font-medium text-rose-700">{{ $pedido->unidadesDanadas() }} dañ.</span>
                                                @endif
                                                @if ($pedido->unidadesFaltantes() > 0)
                                                    <span class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-700">{{ $pedido->unidadesFaltantes() }} falt.</span>
                                                @endif
                                                @if ($pedido->unidadesTrasladadas() > 0)
                                                    <span class="rounded-md bg-violet-50 px-1.5 py-0.5 text-[11px] font-medium text-violet-700">+{{ $pedido->unidadesTrasladadas() }} recibidos</span>
                                                @endif
                                            </div>
                                        @else
                                            <p class="text-xs text-slate-500">Cerrado el {{ $pedido->updated_at?->format('d/m/Y') }}</p>
                                            <p class="mt-1 text-xs text-slate-400">{{ $pedido->unidadesDevueltas() }} devueltas · {{ $pedido->unidadesTransferidas() }} transferidas</p>
                                        @endif
                                        @if ($pedido->tieneIncidenciasPendientes())
                                            <p class="mt-2 inline-flex items-center gap-1 rounded-md bg-rose-50 px-1.5 py-0.5 text-[11px] font-semibold text-rose-700">
                                                <x-icono name="alerta" class="h-3.5 w-3.5" />
                                                Con incidencias pendientes
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <span class="badge {{ $pedido->estado->clases() }}">{{ $pedido->estado->etiqueta() }}</span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if ($puedeDevolver)
                                                <button type="button" wire:click="abrirDevolucion({{ $pedido->id }})"
                                                        class="btn-primario min-h-9 px-3 py-1.5 text-xs" title="Registrar devolución">
                                                    <x-icono name="devoluciones" class="h-4 w-4" />
                                                    Devolver
                                                </button>
                                            @endif

                                            @if ($puedeTrasladar)
                                                <button type="button" wire:click="abrirTraslado({{ $pedido->id }})"
                                                        class="btn-secundario min-h-9 px-3 py-1.5 text-xs" title="Traslado directo a otro pedido">
                                                    <x-icono name="flecha-derecha" class="h-4 w-4" />
                                                    Trasladar
                                                </button>
                                            @endif

                                            <button type="button" wire:click="abrirDetalle({{ $pedido->id }})"
                                                    class="btn-fantasma px-2.5 py-1.5 text-xs" title="Ver detalle">
                                                <x-icono name="ojo" class="h-4 w-4" />
                                                Ver
                                            </button>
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
    @endif

    {{-- ============================================================== --}}
    {{-- Pestaña Incidencias                                           --}}
    {{-- ============================================================== --}}
    @if ($pestana === 'incidencias' && $puedeIncidencias)
        <section class="tarjeta mt-6 overflow-hidden" aria-label="Incidencias de devolución">
            <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display text-lg font-semibold text-ink-950">Dañados y faltantes</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $incidencias->total() }} {{ $incidencias->total() === 1 ? 'incidencia' : 'incidencias' }}</p>
                        </div>
                        @if ($hayFiltrosIncidencias)
                            <button type="button" wire:click="limpiarFiltrosIncidencias" class="btn-fantasma text-xs">
                                <x-icono name="x" class="h-4 w-4" />
                                Limpiar filtros
                            </button>
                        @endif
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="relative xl:col-span-2">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <x-icono name="buscar" class="h-5 w-5" />
                            </span>
                            <input type="search" wire:model.live.debounce.300ms="busquedaIncidencia"
                                   placeholder="Buscar por equipo, código, pedido o cliente…"
                                   class="campo pl-10" aria-label="Buscar incidencias">
                        </div>

                        <div>
                            <select wire:model.live="filtroTipoIncidencia" class="campo" aria-label="Filtrar por tipo de incidencia">
                                <option value="">Todos los tipos</option>
                                @foreach (App\Enums\TipoIncidencia::cases() as $tipo)
                                    <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <select wire:model.live="filtroEstadoIncidencia" class="campo" aria-label="Filtrar por estado de incidencia">
                                <option value="">Todos los estados</option>
                                @foreach (App\Enums\EstadoIncidencia::cases() as $estado)
                                    <option value="{{ $estado->value }}">{{ $estado->etiqueta() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            @if ($incidencias->isEmpty())
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-arena-100 text-slate-400">
                        <x-icono name="check-circulo" class="h-7 w-7" />
                    </span>
                    <p class="mt-4 font-display text-lg font-semibold text-ink-950">No hay incidencias para mostrar</p>
                    <p class="mt-1 max-w-md text-sm text-slate-500">
                        {{ $hayFiltrosIncidencias ? 'Probá con otros filtros o limpiá la búsqueda.' : 'Cuando registres una devolución con equipos dañados o faltantes, vas a verlas acá.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-arena-200 bg-arena-50/70 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                                <th class="px-5 py-3 sm:px-6">Incidencia</th>
                                <th class="px-4 py-3">Equipo</th>
                                <th class="px-4 py-3">Pedido</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-4 py-3">Detalle</th>
                                <th class="px-5 py-3 text-right sm:px-6">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-arena-200">
                            @foreach ($incidencias as $incidencia)
                                <tr class="align-top transition hover:bg-arena-50/60" wire:key="incidencia-{{ $incidencia->id }}">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-semibold {{ $incidencia->tipo->clases() }}">
                                                <x-icono :name="$incidencia->tipo->icono()" class="h-3.5 w-3.5" />
                                                {{ $incidencia->tipo->etiqueta() }}
                                            </span>
                                        </div>
                                        <p class="mt-1.5 font-mono text-xs font-semibold text-ink-950">{{ $incidencia->codigo() }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $incidencia->created_at?->format('d/m/Y H:i') }} h</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $incidencia->usuario?->name ?? 'Sistema' }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-ink-950">{{ $incidencia->producto?->nombre ?? 'Producto eliminado' }}</p>
                                        <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $incidencia->producto?->codigo }}</p>
                                        <p class="mt-1 text-xs font-semibold text-slate-700">{{ $incidencia->cantidad }} {{ $incidencia->cantidad === 1 ? 'unidad' : 'unidades' }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($incidencia->pedido)
                                            <p class="font-mono text-xs font-semibold text-ink-950">{{ $incidencia->pedido->codigo }}</p>
                                            <p class="mt-0.5 text-xs text-slate-600">{{ $incidencia->pedido->cliente }}</p>
                                            @if ($incidencia->pedido->evento)
                                                <p class="mt-0.5 text-xs text-slate-400">{{ $incidencia->pedido->evento }}</p>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400">Sin pedido</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <span class="badge {{ $incidencia->estado->clases() }}">{{ $incidencia->estado->etiqueta() }}</span>
                                        @if ($incidencia->resuelta_en)
                                            <p class="mt-1.5 text-xs text-slate-500">{{ $incidencia->resuelta_en->format('d/m/Y H:i') }} h</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $incidencia->resueltoPor?->name ?? 'Sistema' }}</p>
                                        @endif
                                    </td>
                                    <td class="max-w-[240px] px-4 py-4">
                                        @if ($incidencia->notas)
                                            <p class="text-xs leading-relaxed text-slate-600">{{ $incidencia->notas }}</p>
                                        @else
                                            <p class="text-xs text-slate-400">Sin notas del daño o faltante.</p>
                                        @endif
                                        @if ($incidencia->resolucion_notas)
                                            <p class="mt-1.5 text-xs leading-relaxed text-slate-500"><strong class="font-semibold text-slate-700">Resolución:</strong> {{ $incidencia->resolucion_notas }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex justify-end">
                                            @if ($incidencia->esPendiente() && $usuario->can('resolver', $incidencia))
                                                <button type="button" wire:click="abrirResolucion({{ $incidencia->id }})"
                                                        class="btn-primario min-h-9 px-3 py-1.5 text-xs" title="Resolver incidencia">
                                                    <x-icono name="check-circulo" class="h-4 w-4" />
                                                    Resolver
                                                </button>
                                            @elseif ($incidencia->esPendiente())
                                                <span class="inline-flex items-center gap-1 text-xs text-slate-400" title="Solo el Administrador puede resolver incidencias">
                                                    <x-icono name="candado" class="h-3.5 w-3.5" />
                                                    Solo Administrador
                                                </span>
                                            @else
                                                <span class="text-xs text-slate-400">Resuelta</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-arena-200 px-5 py-3 sm:px-6">
                    {{ $incidencias->links() }}
                </div>
            @endif
        </section>
    @endif

    {{-- ============================================================== --}}
    {{-- Modal: registrar devolución                                   --}}
    {{-- ============================================================== --}}
    @if ($modalDevolucion && $pedidoDevolucion)
        @php
            $itemsDevolucion = $pedidoDevolucion->items->keyBy('id');
        @endphp
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-devolucion"
             x-data x-on:keydown.escape.window="$wire.cerrarDevolucion()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarDevolucion" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-xs font-semibold text-brand-700">{{ $pedidoDevolucion->codigo }}</p>
                            <span class="badge {{ $pedidoDevolucion->estado->clases() }}">{{ $pedidoDevolucion->estado->etiqueta() }}</span>
                        </div>
                        <h2 id="titulo-modal-devolucion" class="mt-2 font-display text-xl font-semibold text-ink-950">Registrar devolución</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $pedidoDevolucion->cliente }} · {{ $pedidoDevolucion->evento ?: 'Sin evento' }}
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarDevolucion"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardarDevolucion" class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <div class="flex items-start gap-3 rounded-2xl border border-sky-100 bg-sky-50/70 px-4 py-3.5 text-xs leading-relaxed text-slate-600">
                            <x-icono name="info" class="mt-0.5 h-5 w-5 shrink-0 text-sky-600" />
                            <p>
                                <strong class="font-semibold text-ink-950">En buen estado:</strong> vuelve al depósito y queda disponible.
                                <strong class="font-semibold text-ink-950">Dañado:</strong> pasa a reparación y genera una incidencia pendiente.
                                <strong class="font-semibold text-ink-950">Faltante:</strong> se descuenta del stock total y genera una incidencia pendiente.
                                El pedido se cierra automáticamente cuando no quedan unidades pendientes.
                            </p>
                        </div>

                        @error('lineas')
                            <p class="error-campo">{{ $message }}</p>
                        @enderror
                        @error('estado')
                            <p class="error-campo">{{ $message }}</p>
                        @enderror
                        @error('notas')
                            <p class="error-campo">{{ $message }}</p>
                        @enderror

                        <div class="space-y-3">
                            @foreach ($lineas as $itemId => $fila)
                                @php
                                    $item = $itemsDevolucion->get((int) $itemId);
                                    $pendienteItem = $item?->pendienteDeDevolucion() ?? 0;
                                @endphp
                                @continue($item === null)

                                <div wire:key="linea-devolucion-{{ $itemId }}" class="rounded-2xl border border-arena-200 bg-arena-50/60 p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-mono text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $item->producto?->codigo }}</p>
                                            <p class="mt-0.5 text-sm font-semibold text-ink-950">{{ $item->producto?->nombre }}</p>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                Pedidas: <strong class="font-semibold text-slate-700">{{ $item->cantidad }}</strong>
                                                · Devueltas: {{ $item->cantidad_devuelta }}
                                                · Transferidas: {{ $item->cantidad_transferida }}
                                                · Dañadas: {{ $item->cantidad_danada }}
                                                · Faltantes: {{ $item->cantidad_faltante }}
                                                · Trasladadas acá: {{ $item->cantidad_trasladada }}
                                            </p>
                                        </div>
                                        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
                                            {{ $pendienteItem }} {{ $pendienteItem === 1 ? 'pendiente' : 'pendientes' }}
                                        </span>
                                    </div>

                                    @error("lineas.{$itemId}")
                                        <p class="error-campo">{{ $message }}</p>
                                    @enderror

                                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                        <div>
                                            <label for="devuelta-{{ $itemId }}" class="etiqueta">Buen estado</label>
                                            <input id="devuelta-{{ $itemId }}" type="number" min="0" max="{{ $pendienteItem }}" step="1" inputmode="numeric"
                                                   wire:model="lineas.{{ $itemId }}.devuelta"
                                                   @class(['campo', 'campo-error' => $errors->has("lineas.{$itemId}.devuelta")])>
                                            @error("lineas.{$itemId}.devuelta")
                                                <p class="error-campo">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="danada-{{ $itemId }}" class="etiqueta">Dañadas</label>
                                            <input id="danada-{{ $itemId }}" type="number" min="0" max="{{ $pendienteItem }}" step="1" inputmode="numeric"
                                                   wire:model="lineas.{{ $itemId }}.danada"
                                                   @class(['campo', 'campo-error' => $errors->has("lineas.{$itemId}.danada")])>
                                            @error("lineas.{$itemId}.danada")
                                                <p class="error-campo">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="faltante-{{ $itemId }}" class="etiqueta">Faltantes</label>
                                            <input id="faltante-{{ $itemId }}" type="number" min="0" max="{{ $pendienteItem }}" step="1" inputmode="numeric"
                                                   wire:model="lineas.{{ $itemId }}.faltante"
                                                   @class(['campo', 'campo-error' => $errors->has("lineas.{$itemId}.faltante")])>
                                            @error("lineas.{$itemId}.faltante")
                                                <p class="error-campo">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <label for="notas-{{ $itemId }}" class="etiqueta">Notas del daño o faltante <span class="font-normal text-slate-400">(opcional)</span></label>
                                        <input id="notas-{{ $itemId }}" type="text" maxlength="500"
                                               wire:model="lineas.{{ $itemId }}.notas"
                                               placeholder="Ej.: golpe en la carcasa, no volvió el cable de alimentación…"
                                               @class(['campo', 'campo-error' => $errors->has("lineas.{$itemId}.notas")])>
                                        @error("lineas.{$itemId}.notas")
                                            <p class="error-campo">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-arena-200 bg-arena-50/60 px-5 py-4 sm:px-6">
                        <button type="button" wire:click="devolverTodo" class="btn-secundario">
                            <x-icono name="check-circulo" class="h-4 w-4" />
                            Devolver todo en buen estado
                        </button>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" wire:click="cerrarDevolucion" class="btn-secundario">Cancelar</button>
                            <button type="submit" class="btn-primario" wire:loading.attr="disabled" wire:target="guardarDevolucion">
                                <x-icono name="check" class="h-5 w-5" />
                                Registrar devolución
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ============================================================== --}}
    {{-- Modal: traslado directo                                      --}}
    {{-- ============================================================== --}}
    @if ($modalTraslado && $pedidoTraslado)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-traslado"
             x-data x-on:keydown.escape.window="$wire.cerrarTraslado()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarTraslado" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-xs font-semibold text-brand-700">{{ $pedidoTraslado->codigo }}</p>
                            <span class="badge {{ $pedidoTraslado->estado->clases() }}">{{ $pedidoTraslado->estado->etiqueta() }}</span>
                        </div>
                        <h2 id="titulo-modal-traslado" class="mt-2 font-display text-xl font-semibold text-ink-950">Traslado directo</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $pedidoTraslado->cliente }} · se devuelve el {{ $pedidoTraslado->fechaDevolucionFormateada() }}
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarTraslado"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardarTraslado" class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <div class="flex items-start gap-3 rounded-2xl border border-sky-100 bg-sky-50/70 px-4 py-3.5 text-xs leading-relaxed text-slate-600">
                            <x-icono name="info" class="mt-0.5 h-5 w-5 shrink-0 text-sky-600" />
                            <p>
                                Los equipos viajan <strong class="font-semibold text-ink-950">directo del evento origen al pedido destino</strong>, sin pasar por el depósito.
                                El origen deja de deber esas unidades y el destino las recibe como parte de lo que ya tenía reservado. El stock no se modifica.
                            </p>
                        </div>

                        @error('estado')
                            <p class="error-campo">{{ $message }}</p>
                        @enderror

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="traslado-item" class="etiqueta">Equipo a trasladar (origen)</label>
                                <select id="traslado-item" wire:model.live="itemOrigenId"
                                        @class(['campo', 'campo-error' => $errors->has('itemOrigenId')])>
                                    @foreach ($itemsOrigenTraslado as $itemOrigen)
                                        <option value="{{ $itemOrigen->id }}">
                                            {{ $itemOrigen->producto?->codigo }} · {{ $itemOrigen->producto?->nombre }} ({{ $itemOrigen->pendienteDeDevolucion() }} pend.)
                                        </option>
                                    @endforeach
                                </select>
                                @error('itemOrigenId')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="traslado-cantidad" class="etiqueta">Cantidad a trasladar</label>
                                <input id="traslado-cantidad" type="number" min="1" step="1" inputmode="numeric"
                                       wire:model="trasladoCantidad"
                                       @class(['campo', 'campo-error' => $errors->has('trasladoCantidad')])>
                                @error('trasladoCantidad')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="traslado-destino" class="etiqueta">Pedido destino</label>
                                <select id="traslado-destino" wire:model.live="trasladoDestinoId"
                                        @disabled($itemOrigenSeleccionado === null || $destinosTraslado->isEmpty())
                                        @class(['campo', 'campo-error' => $errors->has('trasladoDestinoId')])>
                                    <option value="">Seleccioná el pedido que recibe los equipos</option>
                                    @foreach ($destinosTraslado as $destino)
                                        <option value="{{ $destino->id }}">
                                            {{ $destino->codigo }} · {{ $destino->cliente }} — sale {{ $destino->fechaSalidaFormateada() }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($itemOrigenSeleccionado !== null && $destinosTraslado->isEmpty())
                                    <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-800">
                                        No hay pedidos confirmados o preparados que incluyan {{ $itemOrigenSeleccionado->producto?->nombre }} y que todavía necesiten unidades desde el depósito.
                                    </p>
                                @elseif ($itemOrigenSeleccionado === null)
                                    <p class="mt-2 text-xs text-slate-500">Este pedido no tiene equipos pendientes para trasladar.</p>
                                @endif
                                @error('trasladoDestinoId')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if ($itemOrigenSeleccionado !== null && $destinoSeleccionado !== null)
                            <div class="rounded-2xl border border-arena-200 bg-arena-50/70 p-4">
                                <div class="grid gap-3 text-xs text-slate-600 sm:grid-cols-3">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">Pendiente en origen</p>
                                        <p class="mt-1 font-display text-xl font-bold text-ink-950">{{ $itemOrigenSeleccionado->pendienteDeDevolucion() }}</p>
                                        <p class="mt-0.5">unidades de {{ $itemOrigenSeleccionado->producto?->nombre }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">Necesidad del destino</p>
                                        <p class="mt-1 font-display text-xl font-bold text-ink-950">{{ $necesidadDestino }}</p>
                                        <p class="mt-0.5">unidades a cubrir desde el depósito</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">Pedido destino</p>
                                        <p class="mt-1 text-sm font-semibold text-ink-950">{{ $destinoSeleccionado->cliente }}</p>
                                        <p class="mt-0.5">{{ $destinoSeleccionado->fechaSalidaFormateada() }} → {{ $destinoSeleccionado->fechaDevolucionFormateada() }}</p>
                                        @if ($destinoSeleccionado->evento)
                                            <p class="mt-0.5">{{ $destinoSeleccionado->evento }}</p>
                                        @endif
                                    </div>
                                </div>
                                <p class="mt-3 border-t border-arena-200 pt-3 text-xs leading-relaxed text-slate-500">
                                    Podés trasladar hasta <strong class="font-semibold text-slate-700">{{ min($itemOrigenSeleccionado->pendienteDeDevolucion(), $necesidadDestino) }}</strong>
                                    {{ min($itemOrigenSeleccionado->pendienteDeDevolucion(), $necesidadDestino) === 1 ? 'unidad' : 'unidades' }}.
                                </p>
                            </div>
                        @endif

                        @if ($mismoDiaTraslado && $destinoSeleccionado !== null)
                            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4">
                                <div class="flex items-start gap-3">
                                    <x-icono name="alerta" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-rose-900">Traslado el mismo día</p>
                                        <p class="mt-1 text-xs leading-relaxed text-rose-800">
                                            El pedido destino <strong class="font-semibold">{{ $destinoSeleccionado->cliente }}</strong> sale el {{ $destinoSeleccionado->fechaSalidaFormateada() }}, el mismo día en que se devuelve el pedido origen.
                                            Los equipos tienen que viajar directo de un evento al otro sin pasar por el depósito. Confirmá que coordinaste la entrega.
                                        </p>

                                        <label class="mt-3 flex items-start gap-2.5 text-sm text-rose-900">
                                            <input type="checkbox" wire:model="confirmarMismoDia" class="mt-0.5 h-4 w-4 rounded border-rose-300 text-brand-600 focus:ring-brand-500">
                                            <span>Confirmo el traslado directo el mismo día</span>
                                        </label>
                                        @error('confirmarMismoDia')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div>
                            <label for="traslado-notas" class="etiqueta">Notas <span class="font-normal text-slate-400">(opcional)</span></label>
                            <textarea id="traslado-notas" wire:model="trasladoNotas" rows="2" maxlength="500"
                                      placeholder="Dirección de entrega, horario o persona de contacto en el destino"
                                      @class(['campo resize-none', 'campo-error' => $errors->has('trasladoNotas')])></textarea>
                            @error('trasladoNotas')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-arena-200 bg-arena-50/60 px-5 py-4 sm:px-6">
                        <button type="button" wire:click="cerrarTraslado" class="btn-secundario">Cancelar</button>
                        <button type="submit" class="btn-primario" wire:loading.attr="disabled" wire:target="guardarTraslado"
                                @disabled($itemOrigenSeleccionado === null || $destinosTraslado->isEmpty())>
                            <x-icono name="flecha-derecha" class="h-5 w-5" />
                            Registrar traslado directo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ============================================================== --}}
    {{-- Modal: detalle del pedido                                     --}}
    {{-- ============================================================== --}}
    @if ($detallePedido)
        @php
            $esEnEvento = $detallePedido->estado === App\Enums\EstadoPedido::EnEvento;
            $pendienteDetalle = $detallePedido->pendienteDeDevolucion();
        @endphp
        <div class="fixed inset-0 z-[55] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-detalle-devolucion"
             x-data x-on:keydown.escape.window="$wire.cerrarDetalle()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarDetalle" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-xs font-semibold text-brand-700">{{ $detallePedido->codigo }}</p>
                            <span class="badge {{ $detallePedido->estado->clases() }}">{{ $detallePedido->estado->etiqueta() }}</span>
                        </div>
                        <h2 id="titulo-detalle-devolucion" class="mt-2 font-display text-xl font-semibold text-ink-950">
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

                <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5 sm:px-6">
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
                        @if ($detallePedido->notas)
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Notas</dt>
                                <dd class="mt-1 text-sm text-slate-700">{{ $detallePedido->notas }}</dd>
                            </div>
                        @endif
                    </dl>

                    {{-- Contadores --}}
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-7">
                        @foreach ([
                            ['etiqueta' => 'Pedidas', 'valor' => $detallePedido->totalUnidades(), 'clase' => 'text-ink-950'],
                            ['etiqueta' => 'Devueltas', 'valor' => $detallePedido->unidadesDevueltas(), 'clase' => 'text-emerald-700'],
                            ['etiqueta' => 'Transferidas', 'valor' => $detallePedido->unidadesTransferidas(), 'clase' => 'text-sky-700'],
                            ['etiqueta' => 'Recibidas', 'valor' => $detallePedido->unidadesTrasladadas(), 'clase' => 'text-violet-700'],
                            ['etiqueta' => 'Dañadas', 'valor' => $detallePedido->unidadesDanadas(), 'clase' => 'text-rose-700'],
                            ['etiqueta' => 'Faltantes', 'valor' => $detallePedido->unidadesFaltantes(), 'clase' => 'text-amber-700'],
                            ['etiqueta' => 'Pendientes', 'valor' => $pendienteDetalle, 'clase' => $pendienteDetalle > 0 ? 'text-brand-700' : 'text-slate-500'],
                        ] as $contador)
                            <div class="rounded-xl border border-arena-200 bg-white px-3 py-2.5">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-slate-500">{{ $contador['etiqueta'] }}</p>
                                <p class="mt-1 font-display text-xl font-bold leading-none {{ $contador['clase'] }}">{{ $contador['valor'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- Items --}}
                    <div>
                        <h3 class="font-display text-sm font-semibold text-ink-950">Equipos y contadores</h3>
                        <div class="mt-3 overflow-x-auto rounded-2xl border border-arena-200">
                            <table class="w-full min-w-[720px] text-left text-sm">
                                <thead class="bg-arena-50 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Equipo</th>
                                        <th class="px-3 py-2.5 text-center">Pedidas</th>
                                        <th class="px-3 py-2.5 text-center">Devueltas</th>
                                        <th class="px-3 py-2.5 text-center">Transferidas</th>
                                        <th class="px-3 py-2.5 text-center">Recibidas</th>
                                        <th class="px-3 py-2.5 text-center">Dañadas</th>
                                        <th class="px-3 py-2.5 text-center">Faltantes</th>
                                        <th class="px-4 py-2.5 text-center">Pendientes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-arena-200">
                                    @foreach ($detallePedido->items->sortBy('id') as $item)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-mono text-[11px] font-semibold text-slate-500">{{ $item->producto?->codigo }}</p>
                                                <p class="font-medium text-ink-950">{{ $item->producto?->nombre }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-center font-semibold text-ink-950">{{ $item->cantidad }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-700">{{ $item->cantidad_devuelta }}</td>
                                            <td class="px-3 py-3 text-center text-sky-700">{{ $item->cantidad_transferida }}</td>
                                            <td class="px-3 py-3 text-center text-violet-700">{{ $item->cantidad_trasladada }}</td>
                                            <td class="px-3 py-3 text-center text-rose-700">{{ $item->cantidad_danada }}</td>
                                            <td class="px-3 py-3 text-center text-amber-700">{{ $item->cantidad_faltante }}</td>
                                            <td class="px-4 py-3 text-center font-display font-bold {{ $item->pendienteDeDevolucion() > 0 ? 'text-brand-700' : 'text-slate-400' }}">{{ $item->pendienteDeDevolucion() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Traslados --}}
                    @if ($detallePedido->trasladosEnviados->isNotEmpty() || $detallePedido->trasladosRecibidos->isNotEmpty())
                        <div>
                            <h3 class="font-display text-sm font-semibold text-ink-950">Traslados directos</h3>
                            <div class="mt-3 space-y-2">
                                @foreach ($detallePedido->trasladosEnviados as $traslado)
                                    <div class="flex flex-wrap items-start justify-between gap-2 rounded-xl border border-sky-100 bg-sky-50/60 px-4 py-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink-950">
                                                Envió {{ $traslado->cantidad }} {{ $traslado->cantidad === 1 ? 'unidad' : 'unidades' }} de {{ $traslado->producto?->nombre }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-slate-600">
                                                Destino: <span class="font-mono font-semibold">{{ $traslado->pedidoDestino?->codigo }}</span> · {{ $traslado->pedidoDestino?->cliente }}
                                            </p>
                                            @if ($traslado->notas)
                                                <p class="mt-1 text-xs text-slate-500">{{ $traslado->notas }}</p>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($traslado->mismo_dia)
                                                <span class="badge bg-rose-50 text-rose-700">Mismo día</span>
                                            @endif
                                            <span class="text-xs text-slate-500">{{ $traslado->fecha?->format('d/m/Y') }} · {{ $traslado->usuario?->name ?? 'Sistema' }}</span>
                                        </div>
                                    </div>
                                @endforeach

                                @foreach ($detallePedido->trasladosRecibidos as $traslado)
                                    <div class="flex flex-wrap items-start justify-between gap-2 rounded-xl border border-violet-100 bg-violet-50/60 px-4 py-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink-950">
                                                Recibió {{ $traslado->cantidad }} {{ $traslado->cantidad === 1 ? 'unidad' : 'unidades' }} de {{ $traslado->producto?->nombre }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-slate-600">
                                                Origen: <span class="font-mono font-semibold">{{ $traslado->pedidoOrigen?->codigo }}</span> · {{ $traslado->pedidoOrigen?->cliente }}
                                            </p>
                                            @if ($traslado->notas)
                                                <p class="mt-1 text-xs text-slate-500">{{ $traslado->notas }}</p>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($traslado->mismo_dia)
                                                <span class="badge bg-rose-50 text-rose-700">Mismo día</span>
                                            @endif
                                            <span class="text-xs text-slate-500">{{ $traslado->fecha?->format('d/m/Y') }} · {{ $traslado->usuario?->name ?? 'Sistema' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Incidencias --}}
                    @if ($detallePedido->incidencias->isNotEmpty())
                        <div>
                            <h3 class="font-display text-sm font-semibold text-ink-950">Incidencias ({{ $detallePedido->incidencias->count() }})</h3>
                            <div class="mt-3 space-y-2">
                                @foreach ($detallePedido->incidencias->sortByDesc('id') as $incidencia)
                                    <div class="rounded-xl border border-arena-200 bg-white px-4 py-3 text-sm">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-semibold {{ $incidencia->tipo->clases() }}">
                                                    <x-icono :name="$incidencia->tipo->icono()" class="h-3.5 w-3.5" />
                                                    {{ $incidencia->tipo->etiqueta() }}
                                                </span>
                                                <span class="font-mono text-xs font-semibold text-slate-600">{{ $incidencia->codigo() }}</span>
                                                <span class="badge {{ $incidencia->estado->clases() }}">{{ $incidencia->estado->etiqueta() }}</span>
                                            </div>
                                            <span class="text-xs text-slate-500">{{ $incidencia->cantidad }} {{ $incidencia->cantidad === 1 ? 'unidad' : 'unidades' }} · {{ $incidencia->producto?->nombre }}</span>
                                        </div>
                                        @if ($incidencia->notas)
                                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $incidencia->notas }}</p>
                                        @endif
                                        @if ($incidencia->resolucion_notas)
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                <strong class="font-semibold text-slate-700">Resolución ({{ $incidencia->resueltoPor?->name ?? 'Sistema' }}):</strong>
                                                {{ $incidencia->resolucion_notas }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-arena-200 bg-arena-50/60 px-5 py-4 sm:px-6">
                    @if ($esEnEvento && $pendienteDetalle > 0 && $usuario->can('registrarTraslado', $detallePedido))
                        <button type="button" wire:click="abrirTraslado({{ $detallePedido->id }})" class="btn-secundario">
                            <x-icono name="flecha-derecha" class="h-4 w-4" />
                            Traslado directo
                        </button>
                    @endif

                    @if ($esEnEvento && $pendienteDetalle > 0 && $usuario->can('registrarDevolucion', $detallePedido))
                        <button type="button" wire:click="abrirDevolucion({{ $detallePedido->id }})" class="btn-primario">
                            <x-icono name="devoluciones" class="h-5 w-5" />
                            Registrar devolución
                        </button>
                    @endif

                    <button type="button" wire:click="cerrarDetalle" class="btn-fantasma">Cerrar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================== --}}
    {{-- Modal: resolver incidencia                                    --}}
    {{-- ============================================================== --}}
    @if ($incidenciaResolucion)
        <div class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-resolucion"
             x-data x-on:keydown.escape.window="$wire.cerrarResolucion()">
            <div class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm" wire:click="cerrarResolucion" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[94vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-slate-600">{{ $incidenciaResolucion->codigo() }}</span>
                            <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-semibold {{ $incidenciaResolucion->tipo->clases() }}">
                                <x-icono :name="$incidenciaResolucion->tipo->icono()" class="h-3.5 w-3.5" />
                                {{ $incidenciaResolucion->tipo->etiqueta() }}
                            </span>
                        </div>
                        <h2 id="titulo-modal-resolucion" class="mt-2 font-display text-xl font-semibold text-ink-950">Resolver incidencia</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $incidenciaResolucion->producto?->nombre }} · {{ $incidenciaResolucion->cantidad }} {{ $incidenciaResolucion->cantidad === 1 ? 'unidad' : 'unidades' }}
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarResolucion"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardarResolucion" class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <div class="rounded-2xl border border-arena-200 bg-arena-50/70 px-4 py-3 text-xs leading-relaxed text-slate-600">
                            <p>
                                <strong class="font-semibold text-ink-950">Pedido:</strong>
                                <span class="font-mono">{{ $incidenciaResolucion->pedido?->codigo }}</span> · {{ $incidenciaResolucion->pedido?->cliente }}
                            </p>
                            @if ($incidenciaResolucion->notas)
                                <p class="mt-1.5"><strong class="font-semibold text-ink-950">Detalle:</strong> {{ $incidenciaResolucion->notas }}</p>
                            @endif
                            <p class="mt-1.5 text-slate-500">Registrada por {{ $incidenciaResolucion->usuario?->name ?? 'Sistema' }} el {{ $incidenciaResolucion->created_at?->format('d/m/Y H:i') }} h.</p>
                        </div>

                        @error('estado')
                            <p class="error-campo">{{ $message }}</p>
                        @enderror
                        @error('stock')
                            <p class="error-campo">{{ $message }}</p>
                        @enderror

                        <fieldset>
                            <legend class="etiqueta">Resolución</legend>
                            <div class="mt-1 space-y-2.5">
                                @foreach (App\Enums\EstadoIncidencia::resoluciones() as $opcion)
                                    @php
                                        $esReingreso = $opcion === App\Enums\EstadoIncidencia::Reingreso;
                                        $esDanado = $incidenciaResolucion->tipo === App\Enums\TipoIncidencia::Danado;

                                        $descripcionOpcion = match (true) {
                                            $esReingreso && $esDanado => 'La unidad se repara y vuelve al stock disponible. Sale de reparación.',
                                            ! $esReingreso && $esDanado => 'La unidad se descarta: baja del stock total y de reparación.',
                                            $esReingreso => 'La unidad apareció y vuelve al stock total.',
                                            default => 'Se confirma la pérdida. Sin cambios de stock: ya se descontó al registrar la devolución.',
                                        };
                                    @endphp
                                    <label @class([
                                        'flex cursor-pointer items-start gap-3 rounded-2xl border p-3.5 transition',
                                        'border-brand-300 bg-brand-50/60 ring-1 ring-brand-200' => $resolucion === $opcion->value,
                                        'border-arena-200 bg-white hover:border-arena-300' => $resolucion !== $opcion->value,
                                    ])>
                                        <input type="radio" wire:model.live="resolucion" value="{{ $opcion->value }}"
                                               class="mt-0.5 h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-ink-950">{{ $opcion->etiqueta() }}</span>
                                            <span class="mt-0.5 block text-xs leading-relaxed text-slate-600">{{ $descripcionOpcion }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('resolucion')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div>
                            <label for="resolucion-notas" class="etiqueta">Notas de resolución <span class="font-normal text-slate-400">(opcional)</span></label>
                            <textarea id="resolucion-notas" wire:model="resolucionNotas" rows="2" maxlength="500"
                                      placeholder="Ej.: reparado en taller, dado de baja por destrucción total…"
                                      @class(['campo resize-none', 'campo-error' => $errors->has('resolucionNotas')])></textarea>
                            @error('resolucionNotas')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-arena-200 bg-arena-50/60 px-5 py-4 sm:px-6">
                        <button type="button" wire:click="cerrarResolucion" class="btn-secundario">Cancelar</button>
                        <button type="submit" class="btn-primario" wire:loading.attr="disabled" wire:target="guardarResolucion">
                            <x-icono name="check-circulo" class="h-5 w-5" />
                            Resolver incidencia
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
