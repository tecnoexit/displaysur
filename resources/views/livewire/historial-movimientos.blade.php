<div>
    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Depósito</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Movimientos</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                Historial de cambios de stock. Cada alta, ajuste, incidencia o resolución guarda la fecha, el usuario y los valores anteriores y nuevos de total, en reparación y fuera de servicio.
            </p>
        </div>

        <a href="{{ route('productos.index') }}" class="btn-secundario shrink-0">
            <x-icono name="caja" class="h-5 w-5" />
            Ir a Productos
        </a>
    </div>

    {{-- Resumen --}}
    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
        <span class="inline-flex items-center gap-2">
            <x-icono name="movimientos" class="h-4 w-4 text-slate-400" />
            <strong class="font-semibold text-ink-950">{{ $totalMovimientos }}</strong>
            {{ $totalMovimientos === 1 ? 'movimiento registrado' : 'movimientos registrados' }}
        </span>
        <span class="hidden h-4 w-px bg-arena-300 sm:block"></span>
        <span class="text-slate-500">Los movimientos se generan al crear un producto con stock inicial, al ajustar su stock o al registrar devoluciones con dañados, faltantes y sus resoluciones.</span>
    </div>

    {{-- Listado --}}
    <section class="tarjeta mt-6 overflow-hidden" aria-label="Historial de movimientos de stock">
        <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:w-80">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <x-icono name="buscar" class="h-5 w-5" />
                        </span>
                        <input type="search" wire:model.live.debounce.300ms="busqueda"
                               placeholder="Producto, código, motivo o usuario…"
                               class="campo pl-10" aria-label="Buscar movimientos">
                        <span wire:loading wire:target="busqueda" class="absolute inset-y-0 right-3 flex items-center">
                            <svg class="h-4 w-4 animate-spin text-brand-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                            </svg>
                        </span>
                    </div>

                    <label for="filtro-tipo" class="sr-only">Filtrar por tipo de movimiento</label>
                    <select id="filtro-tipo" wire:model.live="filtroTipo" class="campo w-full sm:w-44">
                        <option value="">Todos los tipos</option>
                        @foreach ($tipos as $opcion)
                            <option value="{{ $opcion->value }}">{{ $opcion->etiqueta() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="filtro-desde" class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Desde</label>
                        <input id="filtro-desde" type="date" wire:model.live="desde" class="campo w-[9.75rem]">
                    </div>
                    <div>
                        <label for="filtro-hasta" class="mb-1 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Hasta</label>
                        <input id="filtro-hasta" type="date" wire:model.live="hasta" class="campo w-[9.75rem]">
                    </div>

                    @if ($hayFiltros)
                        <button type="button" wire:click="limpiarFiltros" class="btn-fantasma">
                            <x-icono name="x" class="h-4 w-4" />
                            Limpiar
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="overflow-x-auto transition-opacity" wire:loading.class="opacity-60" wire:target="busqueda,filtroTipo,desde,hasta,limpiarFiltros">
            <table class="min-w-full divide-y divide-arena-200 text-left">
                <caption class="sr-only">Movimientos de stock registrados</caption>
                <thead class="bg-arena-50">
                    <tr class="text-[11px] uppercase tracking-[0.14em] text-slate-500">
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Fecha</th>
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Producto</th>
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Movimiento</th>
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Cambios de stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-arena-200 bg-white">
                    @forelse ($movimientos as $movimiento)
                        <tr wire:key="movimiento-{{ $movimiento->id }}" class="align-top transition hover:bg-arena-50/70">
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <p class="text-sm font-semibold text-ink-950">{{ $movimiento->created_at?->format('d/m/Y') }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $movimiento->created_at?->format('H:i') }} h</p>
                                <p class="mt-1.5 max-w-[9rem] truncate text-xs text-slate-500" title="{{ $movimiento->usuario?->name ?? 'Sistema' }}">
                                    {{ $movimiento->usuario?->name ?? 'Sistema' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 sm:px-6">
                                <p class="text-sm font-semibold text-ink-950">{{ $movimiento->producto?->nombre ?? 'Producto eliminado' }}</p>
                                <p class="mt-0.5 font-mono text-xs font-medium tracking-wide text-slate-500">{{ $movimiento->producto?->codigo }}</p>
                            </td>

                            <td class="px-5 py-4 sm:px-6">
                                <span @class(['badge ring-1 ring-inset', $movimiento->tipo->clases()])>
                                    <x-icono :name="$movimiento->tipo->icono()" class="h-3.5 w-3.5" />
                                    {{ $movimiento->tipo->etiqueta() }}
                                </span>
                                <p class="mt-1.5 max-w-xs text-sm leading-relaxed text-slate-600">{{ $movimiento->motivo ?: 'Sin motivo indicado.' }}</p>
                            </td>

                            <td class="px-5 py-4 sm:px-6">
                                @php $cambios = $movimiento->cambios(); @endphp
                                <div class="flex max-w-md flex-wrap gap-1.5">
                                    @forelse ($cambios as $cambio)
                                        @php
                                            $esTotal = $cambio['campo'] === 'Total';
                                            $positivo = $cambio['delta'] > 0;
                                            $claseChip = $esTotal
                                                ? ($positivo ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-rose-50 text-rose-700 ring-rose-100')
                                                : ($positivo ? 'bg-amber-50 text-amber-700 ring-amber-100' : 'bg-emerald-50 text-emerald-700 ring-emerald-100');
                                        @endphp
                                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $claseChip }}">
                                            <span class="opacity-75">{{ $cambio['campo'] }}</span>
                                            <span class="font-semibold">{{ $cambio['anterior'] }} → {{ $cambio['nuevo'] }}</span>
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-500">Sin cambios en los valores.</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-arena-100 text-slate-500">
                                    <x-icono :name="$hayFiltros ? 'buscar' : 'movimientos'" class="h-6 w-6" />
                                </span>
                                <p class="mt-4 font-display text-lg font-semibold text-ink-950">
                                    {{ $hayFiltros ? 'No encontramos movimientos con esos filtros' : 'Todavía no hay movimientos' }}
                                </p>
                                <p class="mx-auto mt-1 max-w-sm text-sm leading-relaxed text-slate-500">
                                    {{ $hayFiltros ? 'Probá con otro producto, tipo de movimiento o rango de fechas.' : 'Creá un producto con stock inicial o ajustá el stock de uno existente para ver el primer registro.' }}
                                </p>
                                <div class="mt-5 flex justify-center">
                                    @if ($hayFiltros)
                                        <button type="button" wire:click="limpiarFiltros" class="btn-secundario">
                                            <x-icono name="x" class="h-4 w-4" />
                                            Limpiar filtros
                                        </button>
                                    @else
                                        <a href="{{ route('productos.index') }}" class="btn-primario">
                                            <x-icono name="caja" class="h-5 w-5" />
                                            Ir a Productos
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movimientos->hasPages())
            <div class="border-t border-arena-200 px-5 py-4 sm:px-6">
                {{ $movimientos->links() }}
            </div>
        @elseif ($movimientos->count() > 0)
            <div class="border-t border-arena-200 px-5 py-3 text-xs text-slate-500 sm:px-6">
                Mostrando {{ $movimientos->count() }} {{ $movimientos->count() === 1 ? 'movimiento' : 'movimientos' }} · Ordenados del más reciente al más antiguo
            </div>
        @endif
    </section>
</div>
