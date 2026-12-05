{{-- Indikator ketahanan 1–4 (Kurang/Sedang/Baik/Sangat Baik) dengan teks, bukan warna saja. --}}
@props(['label', 'level'])

<div {{ $attributes->class(['flex items-center justify-between gap-2']) }}>
    <dt class="text-slate-400">{{ $label }}</dt>
    <dd class="flex items-center gap-2">
        <span class="flex gap-0.5" aria-hidden="true">
            @for ($i = 1; $i <= 4; $i++)
                <span class="h-1.5 w-3 rounded-full {{ $i <= $level ? ($level >= 3 ? 'bg-emerald-400' : ($level === 2 ? 'bg-amber-400' : 'bg-red-400')) : 'bg-slate-700' }}"></span>
            @endfor
        </span>
        <span class="min-w-20 text-right font-semibold text-slate-200">{{ \App\Support\MaterialGuide::levelLabel($level) }}</span>
    </dd>
</div>
