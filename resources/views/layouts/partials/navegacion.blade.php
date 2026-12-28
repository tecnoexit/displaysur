@php
    $usuario = auth()->user();
    $esAdmin = $usuario?->esAdministrador() ?? false;

    $itemsOperacion = [
        ['nombre' => 'Inicio', 'ruta' => 'dashboard', 'icono' => 'inicio', 'activo' => request()->routeIs('dashboard')],
        ['nombre' => 'Pedidos', 'ruta' => 'pedidos.index', 'icono' => 'pedidos', 'activo' => request()->routeIs('pedidos.*')],
    ];

    if ($usuario?->can('devoluciones.ver')) {
        $itemsOperacion[] = ['nombre' => 'Devoluciones', 'ruta' => 'devoluciones.index', 'icono' => 'devoluciones', 'activo' => request()->routeIs('devoluciones.*')];
    }

    if ($usuario?->can('viewAny', App\Models\PlanoEvento::class)) {
        $itemsOperacion[] = ['nombre' => 'Planos', 'ruta' => 'planos.index', 'icono' => 'plano', 'activo' => request()->routeIs('planos.*') || request()->routeIs('pedidos.plano')];
    }

    $grupos = [
        'Operación' => $itemsOperacion,
        'Depósito' => [
            ['nombre' => 'Productos', 'ruta' => 'productos.index', 'icono' => 'caja', 'activo' => request()->routeIs('productos.*')],
            ['nombre' => 'Categorías', 'ruta' => 'categorias.index', 'icono' => 'etiquetas', 'activo' => request()->routeIs('categorias.*')],
            ['nombre' => 'Movimientos', 'ruta' => 'movimientos.index', 'icono' => 'movimientos', 'activo' => request()->routeIs('movimientos.*')],
        ],
    ];

    if ($esAdmin) {
        $grupos['Administración'] = [
            ['nombre' => 'Usuarios', 'ruta' => 'usuarios.index', 'icono' => 'usuarios', 'activo' => request()->routeIs('usuarios.*')],
        ];
    }

    $movil = $movil ?? false;
@endphp

<div class="flex h-full min-h-0 flex-col">
    <div class="flex items-center justify-between px-5 pb-4 pt-6">
        <a href="{{ route('dashboard') }}" class="rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400" @if ($movil) x-on:click="sidebarAbierto = false" @endif>
            <x-logo />
        </a>

        @if ($movil)
            <button type="button" x-on:click="sidebarAbierto = false" class="flex h-11 w-11 items-center justify-center rounded-xl text-slate-300 transition hover:bg-white/10 hover:text-white" aria-label="Cerrar menú">
                <x-icono name="x" class="h-5 w-5" />
            </button>
        @endif
    </div>

    <nav class="min-h-0 flex-1 space-y-7 overflow-y-auto px-3 pb-6" aria-label="Navegación principal">
        @foreach ($grupos as $titulo => $items)
            <div>
                <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-500">{{ $titulo }}</p>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        <li>
                            @if (! empty($item['ruta']))
                                <a href="{{ route($item['ruta']) }}"
                                   @class([
                                       'group relative flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                       'bg-white/[0.08] text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.06)]' => ! empty($item['activo']),
                                       'text-slate-300 hover:bg-white/[0.05] hover:text-white' => empty($item['activo']),
                                   ])
                                   @if (! empty($item['activo'])) aria-current="page" @endif
                                   @if ($movil) x-on:click="sidebarAbierto = false" @endif
                                >
                                    @if (! empty($item['activo']))
                                        <span class="absolute inset-y-2 left-0 w-1 rounded-r-full bg-brand-500"></span>
                                    @endif
                                    <x-icono :name="$item['icono']" @class(['h-5 w-5 shrink-0', 'text-brand-300' => ! empty($item['activo']), 'text-slate-400 group-hover:text-slate-200' => empty($item['activo'])]) />
                                    <span>{{ $item['nombre'] }}</span>
                                </a>
                            @else
                                <div class="flex min-h-11 cursor-default items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500" title="Disponible en {{ $item['etapa'] }}">
                                    <x-icono :name="$item['icono']" class="h-5 w-5 shrink-0 text-slate-600" />
                                    <span>{{ $item['nombre'] }}</span>
                                    <span class="ml-auto rounded-md bg-white/[0.05] px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">{{ $item['etapa'] }}</span>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-bold text-brand-300 ring-1 ring-inset ring-white/10">
                {{ $usuario?->iniciales }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-white">{{ $usuario?->name }}</p>
                <p class="truncate text-xs text-slate-400">{{ $usuario?->etiquetaRol() }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex h-10 w-10 items-center justify-center rounded-xl text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <x-icono name="salir" class="h-5 w-5" />
                </button>
            </form>
        </div>
    </div>
</div>
