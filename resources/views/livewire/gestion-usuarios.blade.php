<div>
    {{-- Encabezado de la página --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Administración</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-4xl">Usuarios</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                Gestioná quién puede ingresar al sistema y qué rol tiene asignado. Solo el Administrador puede acceder a esta sección.
            </p>
        </div>

        <button type="button" wire:click="abrirCrear" class="btn-primario shrink-0">
            <x-icono name="mas" class="h-5 w-5" />
            Nuevo usuario
        </button>
    </div>

    {{-- Mensajes --}}
    @if (session('exito'))
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800" role="status">
            <x-icono name="check-circulo" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
            <p>{{ session('exito') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800" role="alert">
            <x-icono name="alerta" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
            <p>{{ session('error') }}</p>
        </div>
    @endif

    {{-- Listado --}}
    <section class="tarjeta mt-6 overflow-hidden" aria-label="Listado de usuarios">
        <div class="border-b border-arena-200 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="relative w-full lg:max-w-sm">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-icono name="buscar" class="h-5 w-5" />
                    </span>
                    <input type="search" wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por nombre o correo…"
                           class="campo pl-10" aria-label="Buscar usuarios">
                    <span wire:loading wire:target="busqueda" class="absolute inset-y-0 right-3 flex items-center">
                        <svg class="h-4 w-4 animate-spin text-brand-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                        </svg>
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label for="filtro-rol" class="sr-only">Filtrar por rol</label>
                    <select id="filtro-rol" wire:model.live="filtroRol" class="campo w-full sm:w-48">
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $opcion)
                            <option value="{{ $opcion->value }}">{{ $opcion->etiqueta() }}</option>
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

        <div class="overflow-x-auto transition-opacity" wire:loading.class="opacity-60" wire:target="busqueda,filtroRol,limpiarFiltros,guardar,eliminar">
            <table class="min-w-full divide-y divide-arena-200 text-left">
                <caption class="sr-only">Usuarios con acceso al sistema</caption>
                <thead class="bg-arena-50">
                    <tr class="text-[11px] uppercase tracking-[0.14em] text-slate-500">
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Usuario</th>
                        <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Rol</th>
                        <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell sm:px-6">Alta</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold sm:px-6">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-arena-200 bg-white">
                    @forelse ($usuarios as $usuario)
                        @php $esPropio = $usuario->id === auth()->id(); @endphp
                        <tr wire:key="usuario-{{ $usuario->id }}" class="transition hover:bg-arena-50/70">
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span @class([
                                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold ring-1 ring-inset',
                                        'bg-brand-50 text-brand-700 ring-brand-100' => $usuario->esAdministrador(),
                                        'bg-arena-100 text-ink-800 ring-arena-200' => ! $usuario->esAdministrador(),
                                    ])>
                                        {{ $usuario->iniciales }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink-950">
                                            <span class="truncate">{{ $usuario->name }}</span>
                                            @if ($esPropio)
                                                <span class="badge bg-arena-100 text-slate-600">Vos</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-sm text-slate-500">{{ $usuario->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <span @class([
                                    'badge ring-1 ring-inset',
                                    'bg-brand-50 text-brand-700 ring-brand-100' => $usuario->esAdministrador(),
                                    'bg-sky-50 text-sky-700 ring-sky-100' => ! $usuario->esAdministrador(),
                                ])>
                                    <x-icono :name="$usuario->esAdministrador() ? 'escudo' : 'caja'" class="h-3.5 w-3.5" />
                                    {{ $usuario->etiquetaRol() }}
                                </span>
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-4 text-sm text-slate-500 md:table-cell sm:px-6">
                                {{ $usuario->created_at?->format('d/m/Y') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="abrirEditar({{ $usuario->id }})"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                            aria-label="Editar a {{ $usuario->name }}">
                                        <x-icono name="lapiz" class="h-4 w-4" />
                                        <span class="hidden sm:inline">Editar</span>
                                    </button>

                                    @unless ($esPropio)
                                        <button type="button" wire:click="pedirEliminar({{ $usuario->id }})"
                                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400"
                                                aria-label="Eliminar a {{ $usuario->name }}">
                                            <x-icono name="basura" class="h-4 w-4" />
                                            <span class="hidden sm:inline">Eliminar</span>
                                        </button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-arena-100 text-slate-500">
                                    <x-icono :name="$hayFiltros ? 'buscar' : 'usuarios'" class="h-6 w-6" />
                                </span>
                                <p class="mt-4 font-display text-lg font-semibold text-ink-950">
                                    {{ $hayFiltros ? 'No encontramos usuarios con esos filtros' : 'Todavía no hay usuarios' }}
                                </p>
                                <p class="mx-auto mt-1 max-w-sm text-sm leading-relaxed text-slate-500">
                                    {{ $hayFiltros ? 'Probá con otro nombre, correo o rol.' : 'Creá el primer usuario para que pueda ingresar al sistema.' }}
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
                                            Nuevo usuario
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($usuarios->hasPages())
            <div class="border-t border-arena-200 px-5 py-4 sm:px-6">
                {{ $usuarios->links() }}
            </div>
        @elseif ($usuarios->count() > 0)
            <div class="border-t border-arena-200 px-5 py-3 text-xs text-slate-500 sm:px-6">
                Mostrando {{ $usuarios->count() }} {{ $usuarios->count() === 1 ? 'usuario' : 'usuarios' }}
            </div>
        @endif
    </section>

    {{-- Modal de alta / edición --}}
    @if ($modalAbierto)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-usuario"
             x-data x-on:keydown.escape.window="$wire.cerrarModal()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cerrarModal" aria-hidden="true"></div>

            <div class="relative z-10 flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
                <div class="flex items-start justify-between gap-4 border-b border-arena-200 px-5 py-5 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Usuarios</p>
                        <h2 id="titulo-modal-usuario" class="mt-1 font-display text-xl font-semibold text-ink-950">
                            {{ $usuarioId ? 'Editar usuario' : 'Nuevo usuario' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $usuarioId ? 'Actualizá los datos de acceso o asigná otro rol.' : 'Creá una cuenta y asignale un rol.' }}
                        </p>
                    </div>
                    <button type="button" wire:click="cerrarModal"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-arena-100 hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            aria-label="Cerrar ventana">
                        <x-icono name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="guardar" class="flex min-h-0 flex-1 flex-col" x-data="{ mostrarPassword: false }" novalidate>
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                        <div>
                            <label for="usuario-nombre" class="etiqueta">Nombre y apellido</label>
                            <input id="usuario-nombre" type="text" wire:model="nombre" required maxlength="120"
                                   autocomplete="off" placeholder="Por ejemplo: Martina López"
                                   @class(['campo', 'campo-error' => $errors->has('nombre')])>
                            @error('nombre')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="usuario-email" class="etiqueta">Correo electrónico</label>
                            <input id="usuario-email" type="email" wire:model="email" required maxlength="255"
                                   autocomplete="off" inputmode="email" placeholder="nombre@displaysur.com.ar"
                                   @class(['campo', 'campo-error' => $errors->has('email')])>
                            @error('email')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>

                        <fieldset>
                            <legend class="etiqueta">Rol</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($roles as $opcion)
                                    <label class="relative flex cursor-pointer items-start gap-3 rounded-2xl border border-arena-200 bg-white p-3.5 transition hover:border-arena-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/15 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                                        <input type="radio" wire:model="rol" value="{{ $opcion->value }}" class="mt-0.5 h-4 w-4 shrink-0 border-slate-300 text-brand-600 accent-brand-600 focus:ring-brand-500">
                                        <span class="min-w-0">
                                            <span class="flex items-center gap-1.5 text-sm font-semibold text-ink-950">
                                                <x-icono :name="$opcion->value === 'Administrador' ? 'escudo' : 'caja'" class="h-4 w-4 text-slate-500" />
                                                {{ $opcion->etiqueta() }}
                                            </span>
                                            <span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $opcion->descripcion() }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('rol')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div class="rounded-2xl border border-arena-200 bg-arena-50/70 p-4">
                            <div class="mb-4 flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-ink-950">{{ $usuarioId ? 'Nueva contraseña' : 'Contraseña de acceso' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $usuarioId ? 'Dejala en blanco para conservar la contraseña actual. Mínimo 8 caracteres.' : 'Mínimo 8 caracteres. Compartila por un medio seguro.' }}
                                    </p>
                                </div>
                                <button type="button" x-on:click="mostrarPassword = ! mostrarPassword"
                                        class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                        x-text="mostrarPassword ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="usuario-password" class="etiqueta">
                                        {{ $usuarioId ? 'Contraseña (opcional)' : 'Contraseña' }}
                                    </label>
                                    <input id="usuario-password" type="password" wire:model="password"
                                           x-bind:type="mostrarPassword ? 'text' : 'password'"
                                           autocomplete="new-password"
                                           @class(['campo', 'campo-error' => $errors->has('password')])>
                                </div>
                                <div>
                                    <label for="usuario-password-confirmation" class="etiqueta">Repetir contraseña</label>
                                    <input id="usuario-password-confirmation" type="password" wire:model="password_confirmation"
                                           x-bind:type="mostrarPassword ? 'text' : 'password'"
                                           autocomplete="new-password"
                                           @class(['campo', 'campo-error' => $errors->has('password')])>
                                </div>
                            </div>
                            @error('password')
                                <p class="error-campo">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-arena-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" wire:click="cerrarModal" class="btn-secundario sm:min-w-28">Cancelar</button>
                        <button type="submit" class="btn-primario sm:min-w-40" wire:loading.attr="disabled" wire:target="guardar">
                            <span wire:loading.remove wire:target="guardar">{{ $usuarioId ? 'Guardar cambios' : 'Crear usuario' }}</span>
                            <span wire:loading wire:target="guardar" class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                                </svg>
                                Guardando…
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal de eliminación --}}
    @if ($eliminarId)
        <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
             role="alertdialog" aria-modal="true" aria-labelledby="titulo-modal-eliminar"
             x-data x-on:keydown.escape.window="$wire.cancelarEliminar()">
            <div class="fixed inset-0 bg-ink-950/65 backdrop-blur-sm" wire:click="cancelarEliminar" aria-hidden="true"></div>

            <div class="relative z-10 w-full max-w-md rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100">
                    <x-icono name="alerta" class="h-6 w-6" />
                </span>
                <h2 id="titulo-modal-eliminar" class="mt-4 font-display text-xl font-semibold text-ink-950">¿Eliminar usuario?</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Vas a eliminar la cuenta de <strong class="font-semibold text-ink-950">{{ $eliminarNombre }}</strong>. No va a poder ingresar más al sistema. Esta acción no se puede deshacer.
                </p>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="cancelarEliminar" class="btn-secundario sm:min-w-28">Cancelar</button>
                    <button type="button" wire:click="eliminar" class="btn-peligro sm:min-w-36" wire:loading.attr="disabled" wire:target="eliminar">
                        <x-icono name="basura" class="h-4 w-4" wire:loading.remove wire:target="eliminar" />
                        <span wire:loading.remove wire:target="eliminar">Eliminar usuario</span>
                        <span wire:loading wire:target="eliminar">Eliminando…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
