{{--
    Barang diturunkan di tujuan: ditampilkan pada pelacakan begitu barang diterima, dan di akhir putar ulang.
    Animasi hanya saat status Diterima; pada pesanan Selesai langsung tampak hasil akhirnya. Gaya: .arrival-* di app.css
    Variabel: $position (letak truk, %), $done
--}}
<div class="shipment-arrival {{ $done ? 'is-done' : '' }}" style="--x: {{ $position }}%" data-arrival>
    <p class="arrival-label">{{ __('Barang sudah sampai') }}</p>
    <div class="arrival-building">
        <svg viewBox="0 0 110 76" class="h-full w-full">
            <path d="M6 76V22h98v54z" fill="#64748b"/><path d="M2 14h106v10H2z" fill="#2563eb"/>
            <path d="M14 30h14v9H14zM82 30h14v9H82z" fill="#bae6fd"/>
            <path d="M34 76V32h42v44z" fill="#1e293b"/><path d="M34 32h42v5H34z" fill="#cbd5e1"/>
        </svg>
        @foreach (['32%', '53%', '42.5%'] as $i => $left)
            <span class="shipment-box {{ $loop->last ? 'is-top' : '' }}" style="--i: {{ $i }}; left: {{ $left }}"></span>
        @endforeach
        <span class="shipment-check">✓</span>
    </div>
</div>
