@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    @php
        $primerNombre = explode(' ', trim($usuario->name))[0] ?? $usuario->name;
        $completadas = collect($etapas)->where('estado', 'completada')->count();
        $totalEtapas = count($etapas);
        $porcentaje = (int) round(($completadas / $totalEtapas) * 100);
    @endphp

    {{-- Encabezado --}}
    <section class="relative overflow-hidden rounded-3xl bg-ink-950 px-6 py-7 text-white shadow-[0_30px_70px_-45px_rgba(7,17,31,0.9)] sm:px-8 sm:py-9">
        <div class="login-grid pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-28 left-1/3 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <span class="badge bg-white/10 text-brand-200 ring-1 ring-inset ring-white/10">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>
                        {{ $usuario->etiquetaRol() }}
                    </span>
                    <span class="text-xs font-medium text-slate-400">{{ $fechaHoy }}</span>
                </div>

                <h1 class="mt-4 font-display text-3xl font-bold leading-tight tracking-tight sm:text-4xl">
                    {{ $saludo }}, {{ $primerNombre }}.
                </h1>

                <p class="mt-3 max-w-xl text-sm leading-relaxed text-slate-300 sm:text-[15px]">
                    @if ($esAdmin)
                        El sistema está completo: catálogo y stock, reservas por fechas, hojas de armado, devoluciones parciales, traslados directos, incidencias y el plano táctil del evento con exportación en PNG e impresión.
                    @else
                        Ya podés gestionar el inventario, preparar pedidos, despacharlos, imprimir la hoja de armado, registrar devoluciones, traslados directos e incidencias, y consultar, exportar e imprimir el plano del evento.
                    @endif
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('productos.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-ink-950 transition hover:bg-arena-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 focus-visible:ring-offset-ink-950 active:scale-[0.98]">
                        <x-icono name="caja" class="h-5 w-5" />
                        Ir al depósito
                    </a>
                    <a href="{{ route('pedidos.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400">
                        <x-icono name="pedidos" class="h-5 w-5" />
                        Ir a Pedidos
                    </a>
                    @can('devoluciones.ver')
                        <a href="{{ route('devoluciones.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400">
                            <x-icono name="devoluciones" class="h-5 w-5" />
                            Ir a Devoluciones
                        </a>
                    @endcan
                    @can('viewAny', App\Models\PlanoEvento::class)
                        <a href="{{ route('planos.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400">
                            <x-icono name="plano" class="h-5 w-5" />
                            Ir a Planos
                        </a>
                    @endcan
                    @if ($esAdmin)
                        <a href="{{ route('usuarios.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400">
                            <x-icono name="usuarios" class="h-5 w-5" />
                            Gestionar usuarios
                        </a>
                    @else
                        <a href="{{ route('movimientos.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400">
                            <x-icono name="movimientos" class="h-5 w-5" />
                            Ver movimientos
                        </a>
                    @endif
                    <a href="#acceso" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400">
                        Ver mi acceso
                        <x-icono name="flecha-derecha" class="h-4 w-4" />
                    </a>
                </div>
            </div>

            <div class="hidden shrink-0 items-center gap-5 rounded-2xl border border-white/10 bg-white/[0.05] p-5 backdrop-blur-sm sm:flex lg:flex-col lg:items-center lg:gap-3 xl:flex-row xl:gap-5">
                <div class="relative flex h-24 w-24 items-center justify-center rounded-full" style="background: conic-gradient(#ef5a24 0% {{ $porcentaje }}%, rgba(255,255,255,0.10) {{ $porcentaje }}% 100%);">
                    <div class="flex h-[4.6rem] w-[4.6rem] flex-col items-center justify-center rounded-full bg-ink-950">
                        <span class="font-display text-2xl font-bold leading-none">{{ $completadas }}<span class="text-base font-semibold text-slate-400">/{{ $totalEtapas }}</span></span>
                        <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">Etapas</span>
                    </div>
                </div>
                <div class="lg:text-center xl:text-left">
                    <p class="text-sm font-semibold text-white">Implementación completa</p>
                    <p class="mt-1 max-w-[11rem] text-xs leading-relaxed text-slate-400">Las cinco etapas están completadas y probadas.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Resumen del depósito --}}
    <section class="mt-6" aria-label="Resumen del depósito">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-display text-lg font-semibold text-ink-950">Depósito</h2>
                <p class="text-sm text-slate-500">Stock consolidado del catálogo.</p>
            </div>
            <a href="{{ route('productos.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 transition hover:text-brand-800">
                Ver productos
                <x-icono name="flecha-derecha" class="h-4 w-4" />
            </a>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="tarjeta flex items-center gap-4 p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                    <x-icono name="caja" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Productos</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $inventario['productos'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">en {{ $inventario['categorias'] }} {{ $inventario['categorias'] === 1 ? 'categoría' : 'categorías' }}</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                    <x-icono name="capas" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Unidades totales</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $inventario['total'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">stock físico registrado</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                    <x-icono name="check-circulo" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Disponibles</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $inventario['disponible'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">unidades para alquilar</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100">
                    <x-icono name="reloj" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">No disponibles</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $inventario['en_reparacion'] + $inventario['fuera_servicio'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $inventario['en_reparacion'] }} en reparación · {{ $inventario['fuera_servicio'] }} fuera de servicio</p>
                </div>
            </article>
        </div>
    </section>

    {{-- Resumen de pedidos --}}
    <section class="mt-6" aria-label="Resumen de pedidos">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-display text-lg font-semibold text-ink-950">Pedidos</h2>
                <p class="text-sm text-slate-500">Reservas activas y salidas programadas.</p>
            </div>
            <a href="{{ route('pedidos.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 transition hover:text-brand-800">
                Ver pedidos
                <x-icono name="flecha-derecha" class="h-4 w-4" />
            </a>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                    <x-icono name="pedidos" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Total</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $pedidos['total'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">pedidos registrados</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200">
                    <x-icono name="lapiz" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Borradores</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $pedidos['borrador'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">sin reserva de stock</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                    <x-icono name="check-circulo" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Confirmados</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $pedidos['confirmado'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">listos para preparar</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-inset ring-violet-100">
                    <x-icono name="caja" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Preparados</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $pedidos['preparado'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">listos para despachar</p>
                </div>
            </article>

            <article class="tarjeta flex items-center gap-4 p-4 sm:p-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-200">
                    <x-icono name="reloj" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">En evento</p>
                    <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $pedidos['en_evento'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">pendientes de devolución</p>
                </div>
            </article>
        </div>
    </section>

    {{-- Resumen de devoluciones e incidencias --}}
    @can('devoluciones.ver')
        <section class="mt-6" aria-label="Resumen de devoluciones">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-950">Devoluciones e incidencias</h2>
                    <p class="text-sm text-slate-500">Equipos en evento, devoluciones pendientes y alertas por resolver.</p>
                </div>
                <a href="{{ route('devoluciones.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 transition hover:text-brand-800">
                    Ver devoluciones
                    <x-icono name="flecha-derecha" class="h-4 w-4" />
                </a>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                        <x-icono name="devoluciones" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">En evento</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $devoluciones['en_evento'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $devoluciones['en_evento'] === 1 ? 'pedido pendiente de devolución' : 'pedidos pendientes de devolución' }}</p>
                    </div>
                </article>

                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100">
                        <x-icono name="reloj" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Unidades pendientes</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $devoluciones['pendientes'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">por volver al depósito</p>
                    </div>
                </article>

                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                        <x-icono name="check-circulo" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Cerrados</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $devoluciones['cerrados'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">devoluciones finalizadas</p>
                    </div>
                </article>

                <article class="tarjeta flex items-center gap-4 p-5">
                    <span @class([
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset',
                        'bg-rose-50 text-rose-600 ring-rose-100' => $devoluciones['incidencias_pendientes'] > 0,
                        'bg-slate-100 text-slate-600 ring-slate-200' => $devoluciones['incidencias_pendientes'] === 0,
                    ])>
                        <x-icono name="alerta" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Incidencias pendientes</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $devoluciones['incidencias_pendientes'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $devoluciones['incidencias_resueltas'] }} {{ $devoluciones['incidencias_resueltas'] === 1 ? 'resuelta' : 'resueltas' }}</p>
                    </div>
                </article>
            </div>
        </section>
    @endcan

    {{-- Resumen de planos del evento --}}
    @can('viewAny', App\Models\PlanoEvento::class)
        <section class="mt-6" aria-label="Resumen de planos del evento">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-950">Plano del evento</h2>
                    <p class="text-sm text-slate-500">Planos táctiles armados por pedido, listos para exportar e imprimir.</p>
                </div>
                <a href="{{ route('planos.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 transition hover:text-brand-800">
                    Ver planos
                    <x-icono name="flecha-derecha" class="h-4 w-4" />
                </a>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                        <x-icono name="pedidos" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Pedidos</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $planos['pedidos'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">eventos registrados</p>
                    </div>
                </article>

                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                        <x-icono name="plano" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Con plano</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $planos['con_plano'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">listos para exportar e imprimir</p>
                    </div>
                </article>

                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100">
                        <x-icono name="reloj" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Sin plano</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $planos['sin_plano'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">pendientes de armar</p>
                    </div>
                </article>

                <article class="tarjeta flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                        <x-icono name="capas" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Elementos dibujados</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-ink-950">{{ $planos['elementos'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">en {{ $planos['con_plano'] }} {{ $planos['con_plano'] === 1 ? 'plano' : 'planos' }}</p>
                    </div>
                </article>
            </div>
        </section>
    @endcan

    {{-- Estadísticas (solo Administrador) --}}
    @if ($esAdmin && $estadisticas)
        <section class="mt-6 grid gap-4 sm:grid-cols-3" aria-label="Resumen de usuarios">
            <article class="tarjeta flex flex-col p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">Usuarios totales</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                        <x-icono name="usuarios" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold tracking-tight text-ink-950">{{ $estadisticas['total'] }}</p>
                <p class="mt-2 text-xs text-slate-500">Cuentas con acceso al sistema</p>
            </article>

            <article class="tarjeta flex flex-col p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">Administradores</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-100">
                        <x-icono name="escudo" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold tracking-tight text-ink-950">{{ $estadisticas['administradores'] }}</p>
                <p class="mt-2 text-xs text-slate-500">Acceso total y gestión de usuarios</p>
            </article>

            <article class="tarjeta flex flex-col p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">Depósito</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100">
                        <x-icono name="caja" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 font-display text-4xl font-bold tracking-tight text-ink-950">{{ $estadisticas['deposito'] }}</p>
                <p class="mt-2 text-xs text-slate-500">Inventario, salidas y devoluciones</p>
            </article>
        </section>
    @endif

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
        {{-- Estado de las etapas --}}
        <section class="tarjeta overflow-hidden lg:col-span-2" aria-labelledby="titulo-etapas">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-arena-200 px-5 py-5 sm:px-6">
                <div>
                    <h2 id="titulo-etapas" class="font-display text-lg font-semibold text-ink-950">Estado del proyecto</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Avance por etapas de implementación.</p>
                </div>
                <span class="badge bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">{{ $completadas }} de {{ $totalEtapas }} completadas</span>
            </div>

            <ol class="divide-y divide-arena-200">
                @foreach ($etapas as $indice => $etapa)
                    @php $estaCompleta = $etapa['estado'] === 'completada'; @endphp
                    <li class="flex items-start gap-4 px-5 py-4 sm:px-6">
                        @if ($estaCompleta)
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-[0_8px_18px_-10px_rgba(16,185,129,0.9)]">
                                <x-icono name="check" class="h-5 w-5" />
                            </span>
                        @else
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-arena-200 bg-arena-50 font-display text-sm font-semibold text-slate-500">
                                {{ $indice + 1 }}
                            </span>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 @class(['text-sm font-semibold', 'text-ink-950' => $estaCompleta, 'text-slate-700' => ! $estaCompleta])>{{ $etapa['nombre'] }}</h3>
                                @if ($estaCompleta)
                                    <span class="badge bg-emerald-50 text-emerald-700">Completada</span>
                                @else
                                    <span class="badge bg-arena-100 text-slate-500">Pendiente</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $etapa['detalle'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Acceso según el rol --}}
        <section id="acceso" class="tarjeta overflow-hidden scroll-mt-24" aria-labelledby="titulo-acceso">
            <div class="border-b border-arena-200 px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-ink-950 text-white">
                        <x-icono name="escudo" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="titulo-acceso" class="font-display text-lg font-semibold text-ink-950">Tu acceso</h2>
                        <p class="text-sm text-slate-500">Rol {{ $usuario->etiquetaRol() }}</p>
                    </div>
                </div>
            </div>

            <div class="px-5 py-5 sm:px-6">
                @if ($esAdmin)
                    <p class="text-sm leading-relaxed text-slate-600">
                        Como Administrador tenés acceso total al sistema, incluidos usuarios, pedidos y planos.
                    </p>
                    <ul class="mt-4 space-y-2.5">
                        @foreach (['Usuarios, roles y permisos', 'Inventario, stock y movimientos', 'Pedidos, salidas y hoja de armado', 'Devoluciones, traslados e incidencias', 'Plano táctil, exportación PNG e impresión'] as $item)
                            <li class="flex items-start gap-2.5 text-sm text-slate-700">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                                    <x-icono name="check" class="h-3.5 w-3.5" />
                                </span>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('usuarios.index') }}" class="btn-secundario mt-5 w-full">
                        Ir a Usuarios
                        <x-icono name="flecha-derecha" class="h-4 w-4" />
                    </a>
                @else
                    <p class="text-sm leading-relaxed text-slate-600">
                        Tu rol está orientado a la operación diaria del depósito y a la consulta de pedidos y planos.
                    </p>
                    <ul class="mt-4 space-y-3">
                        <li class="flex items-start gap-2.5 text-sm text-slate-700">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><x-icono name="check" class="h-3.5 w-3.5" /></span>
                            <span><strong class="font-semibold text-ink-950">Depósito:</strong> categorías, productos, stock y movimientos.</span>
                        </li>
                        <li class="flex items-start gap-2.5 text-sm text-slate-700">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><x-icono name="check" class="h-3.5 w-3.5" /></span>
                            <span><strong class="font-semibold text-ink-950">Salidas y devoluciones:</strong> preparar, despachar, recibir y trasladar equipos.</span>
                        </li>
                        <li class="flex items-start gap-2.5 text-sm text-slate-700">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><x-icono name="check" class="h-3.5 w-3.5" /></span>
                            <span><strong class="font-semibold text-ink-950">Consulta e impresión:</strong> pedidos, hoja de armado y planos.</span>
                        </li>
                    </ul>

                    <div class="mt-4 rounded-xl border border-arena-200 bg-arena-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
                        <strong class="font-semibold text-slate-700">No incluido en tu rol:</strong> usuarios, creación o edición de pedidos, edición de planos y resolución de dañados o faltantes.
                    </div>

                    <a href="{{ route('productos.index') }}" class="btn-secundario mt-5 w-full">
                        Ir a Productos
                        <x-icono name="flecha-derecha" class="h-4 w-4" />
                    </a>
                @endif
            </div>
        </section>
    </div>
@endsection
