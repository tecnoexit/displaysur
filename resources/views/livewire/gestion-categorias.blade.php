<div>
    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Depósito</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Categorías</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                Organizá el catálogo en categorías para encontrar los equipos más rápido al armar pedidos y hojas de armado.
            </p>
        </div>

        <button type="button" wire:click="abrirCrear" class="btn-primario shrink-0">
            <x-icono name="mas" class="h-5 w-5" />
            Nueva categoría
        </button>
    </div>

    {{-- Resumen rápido --}}
    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
        <span class="inline-flex items-center gap-2">
            <x-icono name="etiquetas" class="h-4 w-4 text-slate-400" />
            <strong class="font-semibold text-ink-950">{{ $totalCategorias }}</strong>
            {{ $totalCategorias === 1 ? 'categoría' : 'categorías' }}
        </span>
        <span class="hidden h-4 w-px bg-arena-300 sm:block"></span>
        <span class="inline-flex items-center gap-2">
            <x-icono name="caja" class="h-4 w-4 text-slate-400" />
            <strong class="font-semibold text-ink-950">{{ $totalProductos }}</strong>
            {{ $totalProductos === 1 ? 'producto' : 'productos' }} en el catálogo
        </span>
        <a href="{{ route('productos.index') }}" class="ml-auto inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 transition hover:text-brand-800">
            Ver productos
            <x-icono name="flecha-derecha" class="h-4 w-4" />
        </a>
    </div>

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
    <section class="tarjeta mt-6 overflow-hidden" aria-label="Listado de categorías">
        <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative w-full sm:max-w-sm">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-icono name="buscar" class="h-5 w-5" />
                    </span>
                    <input type="search" wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por nombre o descripción…"
                           class="campo pl-10" aria-label="Buscar categorías">
                    <span wire:loading wire:target="busqueda" class="absolute inset-y-0 right-3 flex items-center">
                        <svg class="h-4 w-4 animate-spin text-brand-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                        </svg>
                    </span>
                </div>

                @if ($hayFiltros)
                    <button type="button" wire:click="limpiarFiltros" class="btn-fantasma">
                        <x-icono name="x" class="h-4 w-4" />
                        Limpiar búsqueda
                    </button>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto transition-opacity" wire:loading.class="opacity-60" wire:target="busqueda,limpiarFiltros,guardar,eliminar">
            <table class="min-w-full divide-y divide-arena-200 text-left">
                <caption class="sr-only">Categorías del catálogo</caption>
                <thead class="bg-arena-50">
                    <tr class="text-[11px] uppercase tracking-[0.14em] text-slate-500">
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Categoría</th>
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Productos</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold sm:px-6">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-arena-200 bg-white">
                    @forelse ($categorias as $categoria)
                        <tr wire:key="categoria-{{ $categoria->id }}" class="transition hover:bg-arena-50/70">
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-arena-100 text-ink-800 ring-1 ring-inset ring-arena-200">
                                        <x-icono name="etiquetas" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-ink-950">{{ $categoria->nombre }}</p>
                                        <p class="mt-0.5 max-w-xl text-sm leading-relaxed text-slate-500">
                                            {{ $categoria->descripcion ?: 'Sin descripción.' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                @if ($categoria->productos_count > 0)
                                    <span class="badge bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                                        <x-icono name="caja" class="h-3.5 w-3.5" />
                                        {{ $categoria->productos_count }} {{ $categoria->productos_count === 1 ? 'producto' : 'productos' }}
                                    </span>
                                @else
                                    <span class="badge bg-arena-100 text-slate-500">Sin productos</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="abrirEditar({{ $categoria->id }})"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                            aria-label="Editar {{ $categoria->nombre }}">
                                        <x-icono name="lapiz" class="h-4 w-4" />
                                        <span class="hidden sm:inline">Editar</span>
                                    </button>

                                    <button type="button" wire:click="pedirEliminar({{ $categoria->id }})"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 disabled:cursor-not-allowed disabled:opacity-40"
                                            aria-label="Eliminar {{ $categoria->nombre }}"
                                            title="{{ $categoria->productos_count > 0 ? 'Tiene productos asociados' : 'Eliminar categoría' }}">
                                        <x-icono name="basura" class="h-4 w-4" />
                                        <span class="hidden sm:inline">Eliminar</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-arena-100 text-slate-500">
                                    <x-icono :name="$hayFiltros ? 'buscar' : 'etiquetas'" class="h-6 w-6" />
                                </span>
                                <p class="mt-4 font-display text-lg font-semibold text-ink-950">
                                    {{ $hayFiltros ? 'No encontramos categorías con esa búsqueda' : 'Todavía no hay categorías' }}
                                </p>
                                <p class="mx-auto mt-1 max-w-sm text-sm leading-relaxed text-slate-500">
                                    {{ $hayFiltros ? 'Probá con otro nombre o descripción.' : 'Creá la primera categoría para empezar a cargar productos.' }}
                                </p>
                                <div class="mt-5 flex justify-center">
                                    @if ($hayFiltros)
                                        <button type="button" wire:click="limpiarFiltros" class="btn-secundario">
                                            <x-icono name="x" class="h-4 w-4" />
                                            Limpiar búsqueda
                                        </button>
                                    @else
                                        <button type="button" wire:click="abrirCrear" class="btn-primario">
                                            <x-icono name="mas" class="h-5 w-5" />
                                            Nueva categoría
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categorias->hasPages())
            <div class="border-t border-arena-200 px-5 py-4 sm:px-6">
                {{ $categorias->links() }}
            </div>
        @elseif ($categorias->count() > 0)
            <div class="border-t border-arena-200 px-5 py-3 text-xs text-slate-500 sm:px-6">
                Mostrando {{ $categorias->count() }} {{ $categorias->count() === 1 ? 'categoría' : 'categorías' }}
            </div>
        @endif
    </section>

    {{-- Modal de alta / edición --}}
    @if ($modalAbierto)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-categoria"
             x-data x-on:keydown.escape.window="$wire.cerrarModal()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarModal" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Categorías</p>
                        <h2 id="titulo-modal-categoria" class="mt-1 font-display text-xl font-semibold text-ink-950">
                            {{ $categoriaId ? 'Editar categoría' : 'Nueva categoría' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $categoriaId ? 'Actualizá el nombre o la descripción.' : 'Agrupá productos similares para facilitar su búsqueda.' }}
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarModal"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardar" class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <div>
                            <label for="categoria-nombre" class="etiqueta">Nombre</label>
                            <input id="categoria-nombre" type="text" wire:model="nombre" required maxlength="80"
                                   autocomplete="off" placeholder="Por ejemplo: Televisores"
                                   @class(['campo', 'campo-error' => $errors->has('nombre')])>
                            @error('nombre')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="categoria-descripcion" class="etiqueta">
                                Descripción <span class="font-normal text-slate-400">(opcional)</span>
                            </label>
                            <textarea id="categoria-descripcion" wire:model="descripcion" rows="3" maxlength="255"
                                      placeholder="Qué tipo de equipos incluye esta categoría"
                                      @class(['campo resize-none', 'campo-error' => $errors->has('descripcion')])></textarea>
                            @error('descripcion')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-arena-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" wire:click="cerrarModal" class="btn-secundario sm:min-w-28">Cancelar</button>
                        <button type="submit" class="btn-primario sm:min-w-40" wire:loading.attr="disabled" wire:target="guardar">
                            <span wire:loading.remove wire:target="guardar">{{ $categoriaId ? 'Guardar cambios' : 'Crear categoría' }}</span>
                            <span wire:loading wire:target="guardar">Guardando…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal de eliminación --}}
    @if ($eliminarId)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="alertdialog" aria-modal="true" aria-labelledby="titulo-modal-eliminar-categoria"
             x-data x-on:keydown.escape.window="$wire.cancelarEliminar()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cancelarEliminar" aria-hidden="true"></div>

            <div class="relative z-10 w-full max-w-md rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100">
                    <x-icono name="alerta" class="h-6 w-6" />
                </span>
                <h2 id="titulo-modal-eliminar-categoria" class="mt-4 font-display text-xl font-semibold text-ink-950">¿Eliminar categoría?</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Vas a eliminar la categoría <strong class="font-semibold text-ink-950">{{ $eliminarNombre }}</strong>. Esta acción no se puede deshacer.
                </p>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="cancelarEliminar" class="btn-secundario sm:min-w-28">Cancelar</button>
                    <button type="button" wire:click="eliminar" class="btn-peligro sm:min-w-36" wire:loading.attr="disabled" wire:target="eliminar">
                        <x-icono name="basura" class="h-4 w-4" wire:loading.remove wire:target="eliminar" />
                        <span wire:loading.remove wire:target="eliminar">Eliminar categoría</span>
                        <span wire:loading wire:target="eliminar">Eliminando…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
