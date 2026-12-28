<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#07111f">
    <title>Ingresar · {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..700;1,400..700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-arena-100 font-sans text-slate-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1.04fr_0.96fr]">
        {{-- Panel de marca --}}
        <section class="relative flex flex-col overflow-hidden bg-ink-950 px-6 py-7 text-white sm:px-10 lg:px-14 lg:py-10">
            <div class="login-grid pointer-events-none absolute inset-0 opacity-[0.35]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-28 top-16 h-80 w-80 rounded-full bg-brand-500/25 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-20 h-72 w-72 rounded-full bg-sky-500/15 blur-3xl" aria-hidden="true"></div>

            <div class="relative z-10 flex items-center justify-between gap-4">
                <x-logo />
                <span class="hidden items-center gap-2 rounded-full border border-white/10 bg-white/[0.04] px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-300 sm:inline-flex">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>
                    Gestión de alquileres
                </span>
            </div>

            <div class="relative z-10 mt-10 max-w-xl sm:mt-12 lg:my-auto lg:py-10">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-brand-300">Depósito · Pedidos · Eventos</p>
                <h1 class="mt-4 font-display text-4xl font-bold leading-[1.05] tracking-tight sm:text-5xl xl:text-[3.6rem]">
                    Cada evento,<br>
                    <span class="text-brand-400">en su lugar.</span>
                </h1>
                <p class="mt-5 max-w-lg text-[15px] leading-relaxed text-slate-300 sm:text-base">
                    Televisores, pantallas, micrófonos, traducción y cables: stock, salidas, devoluciones y plano del evento en un solo lugar.
                </p>

                <ul class="mt-8 hidden max-w-lg space-y-3 sm:block lg:mt-10">
                    <li class="flex items-start gap-3.5 rounded-2xl border border-white/[0.08] bg-white/[0.04] p-3.5 backdrop-blur-sm">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500/15 text-brand-300">
                            <x-icono name="caja" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-sm font-semibold text-white">Stock sin sobrerreservas</span>
                            <span class="mt-0.5 block text-sm leading-relaxed text-slate-400">Disponibilidad real por fechas, con bloqueo ante pedidos simultáneos.</span>
                        </span>
                    </li>
                    <li class="flex items-start gap-3.5 rounded-2xl border border-white/[0.08] bg-white/[0.04] p-3.5 backdrop-blur-sm">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-400/10 text-sky-300">
                            <x-icono name="devoluciones" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-sm font-semibold text-white">Devoluciones parciales y traslados</span>
                            <span class="mt-0.5 block text-sm leading-relaxed text-slate-400">Dañados, faltantes y traslados directos entre pedidos, sin contar dos veces el stock.</span>
                        </span>
                    </li>
                    <li class="flex items-start gap-3.5 rounded-2xl border border-white/[0.08] bg-white/[0.04] p-3.5 backdrop-blur-sm">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300">
                            <x-icono name="plano" class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-sm font-semibold text-white">Plano táctil listo para imprimir</span>
                            <span class="mt-0.5 block text-sm leading-relaxed text-slate-400">Armá la distribución del evento y exportala en alta resolución.</span>
                        </span>
                    </li>
                </ul>
            </div>

            <p class="relative z-10 hidden text-xs text-slate-500 lg:block">Displaysur · Gestión de alquileres para eventos</p>
        </section>

        {{-- Formulario --}}
        <section class="flex items-center justify-center px-5 py-10 sm:px-10 lg:px-14 lg:py-12">
            <div class="w-full max-w-md">
                <span class="badge bg-brand-100 text-brand-700">Acceso al sistema</span>
                <h2 class="mt-4 font-display text-3xl font-bold tracking-tight text-ink-950 sm:text-[2.1rem]">Ingresá a tu cuenta</h2>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    Usá el correo y la contraseña que te asignó el Administrador.
                </p>

                @if (session('status'))
                    <div class="mt-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800" role="status">
                        <x-icono name="check-circulo" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" x-data="{ mostrarPassword: false }">
                    @csrf

                    <div>
                        <label for="email" class="etiqueta">Correo electrónico</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <x-icono name="sobre" class="h-5 w-5" />
                            </span>
                            <input id="email" name="email" type="email" value="{{ old('email') }}"
                                   required autofocus autocomplete="username" inputmode="email"
                                   placeholder="nombre@displaysur.com.ar"
                                   @class(['campo pl-11', 'campo-error' => $errors->has('email')])
                                   @error('email') aria-invalid="true" aria-describedby="error-email" @enderror>
                        </div>
                        @error('email')
                            <p id="error-email" class="error-campo">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="etiqueta">Contraseña</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <x-icono name="candado" class="h-5 w-5" />
                            </span>
                            <input id="password" name="password" type="password"
                                   x-bind:type="mostrarPassword ? 'text' : 'password'"
                                   required autocomplete="current-password" placeholder="Tu contraseña"
                                   @class(['campo pl-11 pr-24', 'campo-error' => $errors->has('password')])
                                   @error('password') aria-invalid="true" aria-describedby="error-password" @enderror>
                            <button type="button" x-on:click="mostrarPassword = ! mostrarPassword"
                                    class="absolute inset-y-1 right-1 inline-flex min-w-[5.25rem] items-center justify-center rounded-lg px-3 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                    x-text="mostrarPassword ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                        </div>
                        @error('password')
                            <p id="error-password" class="error-campo">{{ $message }}</p>
                        @enderror
                    </div>

                    <label for="remember" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                               class="h-4 w-4 rounded border-slate-300 text-brand-600 accent-brand-600 focus:ring-brand-500">
                        <span>Mantener la sesión abierta en este dispositivo</span>
                    </label>

                    <button type="submit" class="btn-primario w-full py-3 text-[15px]">
                        Ingresar
                        <x-icono name="flecha-derecha" class="h-5 w-5" />
                    </button>
                </form>

                <div class="mt-8 flex items-start gap-3 rounded-2xl border border-arena-200 bg-white/60 p-4 text-xs leading-relaxed text-slate-600">
                    <x-icono name="candado" class="mt-0.5 h-4 w-4 shrink-0 text-slate-500" />
                    <p>Acceso restringido al personal de Displaysur. Si olvidaste tu contraseña, pedile al Administrador que la restablezca.</p>
                </div>
            </div>
        </section>
    </div>

    @livewireScripts
</body>
</html>
