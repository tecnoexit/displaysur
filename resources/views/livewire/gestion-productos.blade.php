<div>
    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Depósito</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Productos</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                Catálogo de equipos y stock real. El disponible se calcula como <strong class="font-semibold text-slate-700">Total − En reparación − Fuera de servicio</strong>; cada cambio de stock queda registrado en Movimientos.
            </p>
        </div>

        <button type="button" wire:click="abrirCrear" class="btn-primario shrink-0">
            <x-icono name="mas" class="h-5 w-5" />
            Nuevo producto
        </button>
    </div>

    {{-- Estadísticas del inventario --}}
    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen de stock">
        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                <x-icono name="caja" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Productos</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['productos'] }}</p>
                <p class="mt-1 text-xs text-slate-500">en {{ $estadisticas['categorias'] }} {{ $estadisticas['categorias'] === 1 ? 'categoría' : 'categorías' }}</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                <x-icono name="check-circulo" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Disponibles</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['disponible'] }}</p>
                <p class="mt-1 text-xs text-slate-500">unidades para alquilar</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100">
                <x-icono name="reloj" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">En reparación</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['en_reparacion'] }}</p>
                <p class="mt-1 text-xs text-slate-500">unidades no disponibles</p>
            </div>
        </article>

        <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100">
                <x-icono name="alerta" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Fuera de servicio</p>
                <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $estadisticas['fuera_servicio'] }}</p>
                <p class="mt-1 text-xs text-slate-500">de {{ $estadisticas['total'] }} unidades totales</p>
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
    <section class="tarjeta mt-6 overflow-hidden" aria-label="Listado de productos">
        <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="relative w-full lg:max-w-sm">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-icono name="buscar" class="h-5 w-5" />
                    </span>
                    <input type="search" wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por nombre, código o descripción…"
                           class="campo pl-10" aria-label="Buscar productos">
                    <span wire:loading wire:target="busqueda" class="absolute inset-y-0 right-3 flex items-center">
                        <svg class="h-4 w-4 animate-spin text-brand-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                        </svg>
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label for="filtro-categoria" class="sr-only">Filtrar por categoría</label>
                    <select id="filtro-categoria" wire:model.live="filtroCategoria" class="campo w-full sm:w-56">
                        <option value="">Todas las categorías</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>

                    @if ($hayFiltros)
                        <button type="button" wire:click="limpiarFiltros" class="btn-fantasma">
                            <x-icono name="x" class="h-4 w-4" />
                            Limpiar
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="overflow-x-auto transition-opacity" wire:loading.class="opacity-60" wire:target="busqueda,filtroCategoria,limpiarFiltros,guardar,guardarAjuste,eliminar">
            <table class="min-w-full divide-y divide-arena-200 text-left">
                <caption class="sr-only">Productos del catálogo y su stock</caption>
                <thead class="bg-arena-50">
                    <tr class="text-[11px] uppercase tracking-[0.14em] text-slate-500">
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Producto</th>
                        <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell sm:px-6">Categoría</th>
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Stock disponible</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold sm:px-6">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-arena-200 bg-white">
                    @forelse ($productos as $producto)
                        @php $resumen = $resumenes[$producto->id]; @endphp
                        <tr wire:key="producto-{{ $producto->id }}" class="transition hover:bg-arena-50/70">
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-arena-100 text-ink-800 ring-1 ring-inset ring-arena-200">
                                        <x-icono name="caja" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-ink-950">{{ $producto->nombre }}</p>
                                        <p class="mt-0.5 font-mono text-xs font-medium tracking-wide text-slate-500">{{ $producto->codigo }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500 md:hidden">{{ $producto->categoria?->nombre }}</p>
                                        @if ($producto->descripcion)
                                            <p class="mt-1 line-clamp-1 max-w-xs text-xs text-slate-500" title="{{ $producto->descripcion }}">{{ $producto->descripcion }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="hidden whitespace-nowrap px-5 py-4 md:table-cell sm:px-6">
                                <span class="badge bg-arena-100 text-slate-700 ring-1 ring-inset ring-arena-200">
                                    <x-icono name="etiquetas" class="h-3.5 w-3.5 text-slate-500" />
                                    {{ $producto->categoria?->nombre ?? 'Sin categoría' }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-2">
                                    <span @class([
                                        'font-display text-xl font-bold leading-none',
                                        'text-ink-950' => $resumen['disponible'] > 0,
                                        'text-rose-600' => $resumen['disponible'] === 0,
                                    ])>{{ $resumen['disponible'] }}</span>
                                    <span @class([
                                        'badge',
                                        'bg-emerald-50 text-emerald-700' => $resumen['disponible'] > 0,
                                        'bg-rose-50 text-rose-700' => $resumen['disponible'] === 0,
                                    ])>{{ $resumen['disponible'] > 0 ? 'Disponible' : 'Sin stock' }}</span>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Total {{ $resumen['total'] }} · En rep. {{ $resumen['en_reparacion'] }} · Fuera de servicio {{ $resumen['fuera_servicio'] }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="abrirAjuste({{ $producto->id }})"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                            aria-label="Ajustar stock de {{ $producto->nombre }}" title="Ajustar stock">
                                        <x-icono name="ajustar" class="h-4 w-4" />
                                        <span class="hidden xl:inline">Stock</span>
                                    </button>

                                    <button type="button" wire:click="abrirEditar({{ $producto->id }})"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                            aria-label="Editar {{ $producto->nombre }}" title="Editar">
                                        <x-icono name="lapiz" class="h-4 w-4" />
                                        <span class="hidden xl:inline">Editar</span>
                                    </button>

                                    <button type="button" wire:click="pedirEliminar({{ $producto->id }})"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400"
                                            aria-label="Eliminar {{ $producto->nombre }}" title="Eliminar">
                                        <x-icono name="basura" class="h-4 w-4" />
                                        <span class="hidden xl:inline">Eliminar</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-arena-100 text-slate-500">
                                    <x-icono :name="$hayFiltros ? 'buscar' : 'caja'" class="h-6 w-6" />
                                </span>
                                <p class="mt-4 font-display text-lg font-semibold text-ink-950">
                                    {{ $hayFiltros ? 'No encontramos productos con esos filtros' : 'Todavía no hay productos' }}
                                </p>
                                <p class="mx-auto mt-1 max-w-sm text-sm leading-relaxed text-slate-500">
                                    {{ $hayFiltros ? 'Probá con otro nombre, código o categoría.' : 'Cargá el primer equipo o insumo para empezar a controlar el stock.' }}
                                </p>
                                <div class="mt-5 flex justify-center">
                                    @if ($hayFiltros)
                                        <button type="button" wire:click="limpiarFiltros" class="btn-secundario">
                                            <x-icono name="x" class="h-4 w-4" />
                                            Limpiar filtros
                                        </button>
                                    @else
                                        <button type="button" wire:click="abrirCrear" class="btn-primario">
                                            <x-icono name="mas" class="h-5 w-5" />
                                            Nuevo producto
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($productos->hasPages())
            <div class="border-t border-arena-200 px-5 py-4 sm:px-6">
                {{ $productos->links() }}
            </div>
        @elseif ($productos->count() > 0)
            <div class="border-t border-arena-200 px-5 py-3 sm:px-6">
                <p class="text-xs text-slate-500">
                    Mostrando {{ $productos->count() }} {{ $productos->count() === 1 ? 'producto' : 'productos' }} · El stock se modifica solo desde «Stock» para conservar el historial.
                </p>
            </div>
        @endif
    </section>

    {{-- Modal de alta / edición del producto --}}
    @if ($modalAbierto)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-producto"
             x-data x-on:keydown.escape.window="$wire.cerrarModal()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarModal" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Catálogo</p>
                        <h2 id="titulo-modal-producto" class="mt-1 font-display text-xl font-semibold text-ink-950">
                            {{ $productoId ? 'Editar producto' : 'Nuevo producto' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $productoId ? 'Actualizá los datos del catálogo. El stock se cambia desde «Ajustar stock».' : 'Completá los datos del equipo y, si ya lo tenés, su stock inicial.' }}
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
                        @if ($categorias->isEmpty())
                            <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-800">
                                <x-icono name="alerta" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                                <p>
                                    Todavía no hay categorías cargadas. Para guardar un producto primero tenés que
                                    <a href="{{ route('categorias.index') }}" class="font-semibold underline underline-offset-2 hover:text-amber-950">crear una categoría</a>.
                                </p>
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="producto-nombre" class="etiqueta">Nombre</label>
                                <input id="producto-nombre" type="text" wire:model="nombre" required maxlength="120"
                                       autocomplete="off" placeholder="Por ejemplo: TV LED 55&quot; 4K"
                                       @class(['campo', 'campo-error' => $errors->has('nombre')])>
                                @error('nombre')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="producto-codigo" class="etiqueta">Código</label>
                                <input id="producto-codigo" type="text" wire:model="codigo" required maxlength="40"
                                       autocomplete="off" placeholder="TV-55-4K" class="campo font-mono uppercase placeholder:font-sans placeholder:normal-case @error('codigo') campo-error @enderror">
                                <p class="mt-1.5 text-xs text-slate-500">Identificador único. Se guarda en mayúsculas.</p>
                                @error('codigo')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="producto-categoria" class="etiqueta">Categoría</label>
                                <select id="producto-categoria" wire:model="categoriaId" required
                                        @class(['campo', 'campo-error' => $errors->has('categoriaId')])>
                                    <option value="">Seleccioná una categoría</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('categoriaId')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="producto-descripcion" class="etiqueta">
                                    Descripción <span class="font-normal text-slate-400">(opcional)</span>
                                </label>
                                <textarea id="producto-descripcion" wire:model="descripcion" rows="3" maxlength="1000"
                                          placeholder="Marca, modelo, características o accesorios incluidos"
                                          @class(['campo resize-none', 'campo-error' => $errors->has('descripcion')])></textarea>
                                @error('descripcion')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if (! $productoId)
                            <div class="rounded-2xl border border-arena-200 bg-arena-50/70 p-4">
                                <div class="mb-4">
                                    <p class="text-sm font-semibold text-ink-950">Stock inicial</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                        Unidades que ya tenés en depósito. Si lo dejás en cero podés cargarlas después con un ajuste.
                                        Las unidades en reparación y fuera de servicio forman parte del stock total.
                                    </p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label for="producto-stock-total" class="etiqueta">Stock total</label>
                                        <input id="producto-stock-total" type="number" wire:model="stockTotal" min="0" max="100000" step="1" inputmode="numeric"
                                               @class(['campo', 'campo-error' => $errors->has('stockTotal')])>
                                    </div>
                                    <div>
                                        <label for="producto-en-reparacion" class="etiqueta">En reparación</label>
                                        <input id="producto-en-reparacion" type="number" wire:model="enReparacion" min="0" max="100000" step="1" inputmode="numeric"
                                               @class(['campo', 'campo-error' => $errors->has('enReparacion')])>
                                        @error('enReparacion')
                                            <p class="error-campo">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="producto-fuera-servicio" class="etiqueta">Fuera de servicio</label>
                                        <input id="producto-fuera-servicio" type="number" wire:model="fueraServicio" min="0" max="100000" step="1" inputmode="numeric"
                                               @class(['campo', 'campo-error' => $errors->has('fueraServicio')])>
                                        @error('fueraServicio')
                                            <p class="error-campo">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                @error('stockTotal')
                                    <p class="error-campo">{{ $message }}</p>
                                @enderror
                            </div>
                        @elseif ($productoEdicion && $resumenEdicion)
                            <div class="flex items-start gap-3 rounded-2xl border border-arena-200 bg-arena-50/70 px-4 py-3.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-slate-600 ring-1 ring-inset ring-arena-200">
                                    <x-icono name="ajustar" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0 text-sm">
                                    <p class="font-semibold text-ink-950">Stock actual: {{ $resumenEdicion['disponible'] }} disponibles</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                        Total {{ $resumenEdicion['total'] }} · En reparación {{ $resumenEdicion['en_reparacion'] }} · Fuera de servicio {{ $resumenEdicion['fuera_servicio'] }}.
                                        Para modificarlo, cerrá esta ventana y usá «Ajustar stock».
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-arena-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" wire:click="cerrarModal" class="btn-secundario sm:min-w-28">Cancelar</button>
                        <button type="submit" class="btn-primario sm:min-w-44" wire:loading.attr="disabled" wire:target="guardar">
                            <span wire:loading.remove wire:target="guardar">{{ $productoId ? 'Guardar cambios' : 'Crear producto' }}</span>
                            <span wire:loading wire:target="guardar">Guardando…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal de ajuste de stock --}}
    @if ($ajusteId && $productoAjuste && $resumenAjuste)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-ajuste"
             x-data x-on:keydown.escape.window="$wire.cerrarAjuste()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarAjuste" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Movimiento de stock</p>
                        <h2 id="titulo-modal-ajuste" class="mt-1 truncate font-display text-xl font-semibold text-ink-950">Ajustar stock</h2>
                        <p class="mt-1 truncate text-sm text-slate-500">
                            {{ $productoAjuste->nombre }} <span class="font-mono text-xs text-slate-400">· {{ $productoAjuste->codigo }}</span>
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarAjuste"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardarAjuste" class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <div class="grid grid-cols-2 gap-3 rounded-2xl border border-arena-200 bg-arena-50/70 p-4 sm:grid-cols-4">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Total</p>
                                <p class="mt-1 font-display text-2xl font-bold leading-none text-ink-950">{{ $resumenAjuste['total'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">En reparación</p>
                                <p class="mt-1 font-display text-2xl font-bold leading-none text-amber-600">{{ $resumenAjuste['en_reparacion'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Fuera de servicio</p>
                                <p class="mt-1 font-display text-2xl font-bold leading-none text-rose-600">{{ $resumenAjuste['fuera_servicio'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Disponible</p>
                                <p class="mt-1 font-display text-2xl font-bold leading-none text-emerald-600">{{ $resumenAjuste['disponible'] }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-ink-950">Nuevos valores</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Ingresá cómo queda el stock después del ajuste. En reparación y fuera de servicio no pueden superar al stock total.
                            </p>

                            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="ajuste-total" class="etiqueta">Stock total</label>
                                    <input id="ajuste-total" type="number" wire:model="ajusteTotal" required min="0" max="100000" step="1" inputmode="numeric"
                                           @class(['campo', 'campo-error' => $errors->has('ajusteTotal')])>
                                    @error('ajusteTotal')
                                        <p class="error-campo">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="ajuste-reparacion" class="etiqueta">En reparación</label>
                                    <input id="ajuste-reparacion" type="number" wire:model="ajusteEnReparacion" required min="0" max="100000" step="1" inputmode="numeric"
                                           @class(['campo', 'campo-error' => $errors->has('ajusteEnReparacion')])>
                                    @error('ajusteEnReparacion')
                                        <p class="error-campo">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="ajuste-fuera-servicio" class="etiqueta">Fuera de servicio</label>
                                    <input id="ajuste-fuera-servicio" type="number" wire:model="ajusteFueraServicio" required min="0" max="100000" step="1" inputmode="numeric"
                                           @class(['campo', 'campo-error' => $errors->has('ajusteFueraServicio')])>
                                    @error('ajusteFueraServicio')
                                        <p class="error-campo">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="ajuste-motivo" class="etiqueta">Motivo del ajuste</label>
                            <input id="ajuste-motivo" type="text" wire:model="ajusteMotivo" required minlength="3" maxlength="255"
                                   autocomplete="off" placeholder="Ej.: compra de equipos, recuento físico, equipo a reparación"
                                   @class(['campo', 'campo-error' => $errors->has('ajusteMotivo')])>
                            @error('ajusteMotivo')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-start gap-2.5 rounded-xl border border-arena-200 bg-white px-3.5 py-3 text-xs leading-relaxed text-slate-500">
                            <x-icono name="info" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                            <p>El ajuste queda registrado en Movimientos con fecha, usuario y valores anteriores y nuevos.</p>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-arena-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" wire:click="cerrarAjuste" class="btn-secundario sm:min-w-28">Cancelar</button>
                        <button type="submit" class="btn-primario sm:min-w-40" wire:loading.attr="disabled" wire:target="guardarAjuste">
                            <span wire:loading.remove wire:target="guardarAjuste">Guardar ajuste</span>
                            <span wire:loading wire:target="guardarAjuste">Guardando…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal de eliminación --}}
    @if ($eliminarId)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="alertdialog" aria-modal="true" aria-labelledby="titulo-modal-eliminar-producto"
             x-data x-on:keydown.escape.window="$wire.cancelarEliminar()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cancelarEliminar" aria-hidden="true"></div>

            <div class="relative z-10 w-full max-w-md rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100">
                    <x-icono name="alerta" class="h-6 w-6" />
                </span>
                <h2 id="titulo-modal-eliminar-producto" class="mt-4 font-display text-xl font-semibold text-ink-950">¿Eliminar producto?</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Vas a eliminar <strong class="font-semibold text-ink-950">{{ $eliminarNombre }}</strong> del catálogo. Esta acción no se puede deshacer.
                </p>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="cancelarEliminar" class="btn-secundario sm:min-w-28">Cancelar</button>
                    <button type="button" wire:click="eliminar" class="btn-peligro sm:min-w-40" wire:loading.attr="disabled" wire:target="eliminar">
                        <x-icono name="basura" class="h-4 w-4" wire:loading.remove wire:target="eliminar" />
                        <span wire:loading.remove wire:target="eliminar">Eliminar producto</span>
                        <span wire:loading wire:target="eliminar">Eliminando…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
