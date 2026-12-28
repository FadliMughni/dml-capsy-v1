{{-- Penutup untuk pesanan Selesai. Animasi diputar sekali saat halaman dibuka; gaya: .complete-* di app.css --}}
<div class="mt-6 flex flex-col items-center gap-4 rounded-2xl border border-emerald-400/40 bg-emerald-400/10 px-5 py-5 text-center sm:flex-row sm:text-left" data-order-complete>
    <svg viewBox="0 0 120 84" class="w-32 shrink-0 overflow-visible" aria-hidden="true">
        @foreach ([[12, 26, '#dc2626'], [24, 8, '#f59e0b'], [42, 2, '#38bdf8'], [78, 2, '#34d399'], [97, 9, '#dc2626'], [110, 28, '#f59e0b'], [6, 48, '#34d399'], [114, 50, '#38bdf8']] as $i => [$x, $y, $color])
            <rect class="complete-confetti" style="--dx: {{ 60 - $x }}px; --dy: {{ 44 - $y }}px" x="{{ $x - 3 }}" y="{{ $y }}" width="6" height="{{ $i % 2 ? 6 : 9 }}" rx="1" fill="{{ $color }}"/>
        @endforeach
        <g class="complete-box">
            <path d="M30 40h60v40H30z" fill="#d6a56a" stroke="#92602c" stroke-width="1.500"/><path d="M54 40h12v40H54z" fill="#b98046"/>
            <path d="M30 40l-8-9M90 40l8-9" stroke="#92602c" stroke-width="4" stroke-linecap="round"/>
        </g>
        <g class="complete-check"><circle cx="60" cy="42" r="19" fill="#059669" stroke="#ffffff" stroke-width="3"/><path d="M51 42.500l6.500 6.500L70 36" fill="none" stroke="#ffffff" stroke-width="4.500" stroke-linecap="round" stroke-linejoin="round" pathLength="1"/></g>
    </svg>
    <div>
        <p class="text-lg font-bold text-white">{{ __('Terima kasih, pesanan Anda sudah selesai') }}</p>
        <p class="mt-1 text-sm text-slate-300">{{ __($order->memberDescription()) }}</p>
        @if ($order->completed_at)<p class="mt-1 text-sm text-slate-400">{{ $order->completed_at->translatedFormat('l, d F Y · H:i') }} {{ __('WIB') }}</p>@endif
    </div>
</div>
