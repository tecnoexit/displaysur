@props(['compacto' => false])

<div class="flex items-center gap-3">
    <span class="relative flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/[0.06] ring-1 ring-inset ring-white/10">
        <svg viewBox="0 0 40 40" class="h-9 w-9" aria-hidden="true">
            <rect x="4" y="7" width="23" height="16" rx="4" fill="#EF5A24" />
            <rect x="13" y="16" width="23" height="16" rx="4" fill="#FFB38A" />
            <rect x="19" y="21" width="11" height="6.5" rx="1.8" fill="#0C192B" />
            <rect x="23.5" y="28" width="2" height="3.5" fill="#0C192B" />
        </svg>
    </span>

    @unless ($compacto)
        <span class="min-w-0">
            <span class="block font-display text-[1.35rem] font-bold leading-none tracking-tight text-white">Displaysur</span>
            <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Alquiler de equipos</span>
        </span>
    @endunless
</div>
