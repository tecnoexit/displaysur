<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#07111f">
    <title>@yield('titulo', 'Panel') · {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..700;1,400..700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('estilos')
</head>
<body class="min-h-full">
    <div x-data="{ sidebarAbierto: false }" x-on:keydown.escape.window="sidebarAbierto = false" class="min-h-screen lg:pl-72">
        {{-- Fondo del menú móvil --}}
        <div x-show="sidebarAbierto" x-cloak x-transition.opacity.duration.200ms
             class="fixed inset-0 z-40 bg-ink-950/65 backdrop-blur-sm lg:hidden"
             x-on:click="sidebarAbierto = false" aria-hidden="true"></div>

        {{-- Menú lateral móvil / tablet --}}
        <aside x-show="sidebarAbierto" x-cloak
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[86vw] flex-col bg-ink-950 shadow-2xl lg:hidden"
               role="dialog" aria-modal="true" aria-label="Menú de navegación">
            @include('layouts.partials.navegacion', ['movil' => true])
        </aside>

        {{-- Menú lateral de escritorio --}}
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col overflow-hidden bg-ink-950 lg:flex">
            <div class="pointer-events-none absolute -right-24 top-24 h-56 w-56 rounded-full bg-brand-500/10 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 h-56 w-56 rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex h-full min-h-0 flex-col">
                @include('layouts.partials.navegacion', ['movil' => false])
            </div>
        </aside>

        <div class="flex min-h-screen flex-col">
            {{-- Barra superior móvil / tablet --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-arena-200/80 bg-arena-100/90 px-4 backdrop-blur-md lg:hidden">
                <button type="button" x-on:click="sidebarAbierto = true"
                        class="flex h-11 w-11 items-center justify-center rounded-xl border border-arena-200 bg-white text-ink-900 shadow-sm transition hover:bg-arena-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        aria-label="Abrir menú">
                    <x-icono name="menu" class="h-5 w-5" />
                </button>

                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-ink-950">
                        <svg viewBox="0 0 40 40" class="h-8 w-8" aria-hidden="true">
                            <rect x="4" y="7" width="23" height="16" rx="4" fill="#EF5A24" />
                            <rect x="13" y="16" width="23" height="16" rx="4" fill="#FFB38A" />
                            <rect x="19" y="21" width="11" height="6.5" rx="1.8" fill="#0C192B" />
                        </svg>
                    </span>
                    <span class="font-display text-lg font-bold tracking-tight text-ink-950">Displaysur</span>
                </div>

                <div class="ml-auto flex h-10 w-10 items-center justify-center rounded-xl bg-ink-900 text-xs font-bold text-white">
                    {{ auth()->user()?->iniciales }}
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-8 xl:px-12">
                <div class="mx-auto w-full @yield('ancho', 'max-w-[1320px]')">
                    @yield('contenido')
                </div>
            </main>

            <footer class="px-4 pb-6 sm:px-6 lg:px-10 xl:px-12">
                <div class="mx-auto flex w-full max-w-[1320px] flex-col gap-1 border-t border-arena-200 pt-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>{{ config('app.name') }} · Gestión de alquileres para eventos</p>
                    <p>Zona horaria: America/Argentina/Buenos_Aires</p>
                </div>
            </footer>
        </div>
    </div>

    @livewireScripts
</body>
</html>
