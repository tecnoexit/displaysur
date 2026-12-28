<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hoja de armado · {{ $pedido->codigo }} · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { size: A4 portrait; margin: 14mm; }
            body { background: #fff !important; }
            .no-imprimir { display: none !important; }
            .hoja { box-shadow: none !important; border: 0 !important; margin: 0 !important; padding: 0 !important; max-width: none !important; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-arena-100 font-sans text-slate-900 antialiased">
    <div class="no-imprimir mx-auto flex max-w-4xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
        <a href="{{ route('pedidos.index') }}" class="btn-secundario">
            <x-icono name="flecha-derecha" class="h-4 w-4 rotate-180" />
            Volver a pedidos
        </a>
        <button type="button" onclick="window.print()" class="btn-primario">
            <x-icono name="imprimir" class="h-5 w-5" />
            Imprimir hoja
        </button>
    </div>

    <main class="hoja mx-auto max-w-4xl rounded-2xl border border-arena-200 bg-white px-6 py-8 shadow-sm sm:px-10 sm:py-10">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-arena-200 pb-6">
            <div>
                <p class="font-display text-2xl font-bold tracking-tight text-ink-950">Displaysur</p>
                <p class="mt-0.5 text-xs font-medium uppercase tracking-[0.18em] text-brand-600">Alquiler de equipos para eventos</p>
            </div>
            <div class="text-right">
                <p class="font-mono text-sm font-bold text-ink-950">{{ $pedido->codigo }}</p>
                <span class="mt-1 inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $pedido->estado->clases() }}">
                    {{ $pedido->estado->etiqueta() }}
                </span>
                <p class="mt-1 text-xs text-slate-500">Impreso el {{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </header>

        <section class="mt-6">
            <h1 class="font-display text-xl font-bold text-ink-950">Hoja de armado</h1>
            <p class="mt-1 text-sm text-slate-500">Listado de equipos a preparar y despachar para el evento.</p>
        </section>

        <dl class="mt-6 grid gap-4 rounded-xl border border-arena-200 bg-arena-50/70 p-4 sm:grid-cols-2">
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Cliente</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-950">{{ $pedido->cliente }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Evento</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-950">{{ $pedido->evento ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Lugar</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $pedido->lugar ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Contacto</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $pedido->contacto ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Salida</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-950">{{ $pedido->fechaSalidaFormateada() }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Devolución</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-950">{{ $pedido->fechaDevolucionFormateada() }}</dd>
            </div>
            @if ($pedido->notas)
                <div class="sm:col-span-2">
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Notas</dt>
                    <dd class="mt-1 text-sm text-slate-700">{{ $pedido->notas }}</dd>
                </div>
            @endif
        </dl>

        <section class="mt-7">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-sm font-bold uppercase tracking-[0.12em] text-ink-950">Equipos</h2>
                <p class="text-xs font-medium text-slate-500">{{ $pedido->items->count() }} {{ $pedido->items->count() === 1 ? 'ítem' : 'ítems' }} · {{ $pedido->totalUnidades() }} unidades</p>
            </div>

            <table class="mt-3 w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-y border-ink-900 bg-ink-950 text-white">
                        <th class="w-10 px-3 py-2.5 text-center text-[11px] font-semibold">✓</th>
                        <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em]">Código</th>
                        <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em]">Equipo</th>
                        <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-[0.08em]">Categoría</th>
                        <th class="w-24 px-3 py-2.5 text-right text-[11px] font-semibold uppercase tracking-[0.08em]">Cantidad</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-arena-200">
                    @foreach ($pedido->items->sortBy(fn ($item) => $item->producto?->nombre ?? '') as $item)
                        <tr>
                            <td class="px-3 py-3 text-center"><span class="inline-block h-4 w-4 rounded border border-slate-400"></span></td>
                            <td class="px-3 py-3 font-mono text-xs font-semibold text-slate-700">{{ $item->producto?->codigo }}</td>
                            <td class="px-3 py-3 font-medium text-ink-950">{{ $item->producto?->nombre }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $item->producto?->categoria?->nombre }}</td>
                            <td class="px-3 py-3 text-right font-display text-base font-bold text-ink-950">{{ $item->cantidad }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-ink-950 font-semibold">
                        <td colspan="4" class="px-3 py-3 text-right text-xs uppercase tracking-[0.1em] text-slate-600">Total de unidades</td>
                        <td class="px-3 py-3 text-right font-display text-base font-bold text-ink-950">{{ $pedido->totalUnidades() }}</td>
                    </tr>
                </tfoot>
            </table>
        </section>

        <section class="mt-10 grid gap-8 sm:grid-cols-2">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Preparado por</p>
                <div class="mt-8 border-b border-slate-300"></div>
                <p class="mt-1.5 text-xs text-slate-400">Nombre, firma y fecha</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">Retirado por</p>
                <div class="mt-8 border-b border-slate-300"></div>
                <p class="mt-1.5 text-xs text-slate-400">Nombre, firma y DNI</p>
            </div>
        </section>

        <footer class="mt-10 border-t border-arena-200 pt-4 text-center text-[11px] text-slate-400">
            Displaysur · Alquiler de equipos para eventos · Documento de uso interno para el depósito
        </footer>
    </main>
</body>
</html>
