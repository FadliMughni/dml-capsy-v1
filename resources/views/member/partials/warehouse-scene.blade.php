{{--
    Animasi selama barang masih di gudang: lini produksi (Dalam Produksi / Persiapan) lalu pemuatan (Siap Dikirim).
    Hanya ilustrasi dari status pesanan; gaya: .warehouse-* di app.css
--}}
@use('App\Enums\OrderStatus')
@php
    $ready = $order->status === OrderStatus::SiapDikirim;
    $since = $ready ? $order->ready_at : $order->production_started_at;
@endphp

<section class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-6" aria-labelledby="judul-gudang" data-warehouse-scene="{{ $ready ? 'loading' : 'production' }}">
    <h2 id="judul-gudang" class="text-lg font-bold text-white">{{ __('Barang Anda di gudang') }}</h2>
    <p class="mt-1 text-sm text-slate-300">
        {{ __($ready ? 'Barang selesai disiapkan dan menunggu dimuat ke kendaraan.' : 'Barang diproduksi atau disiapkan, lalu dikemas.') }}
        @if ($since)<span class="block text-slate-400">{{ __('Sejak') }} {{ $since->translatedFormat('l, d F Y · H:i') }} {{ __('WIB') }} · {{ __('Gudang DML, Curug, Tangerang') }}</span>@endif
    </p>

    @if ($ready)
        <div class="shipment-scene warehouse-loading" aria-hidden="true">
            <svg viewBox="0 0 110 76" class="warehouse-building">
                <path d="M4 76V26L55 5l51 21v50z" fill="#475569"/><path d="M0 28L55 5l55 23" fill="none" stroke="#dc2626" stroke-width="5" stroke-linejoin="round"/>
                <text x="55" y="33" text-anchor="middle" font-size="12" font-weight="900" fill="#ffffff" font-family="inherit">DML</text>
                <path d="M24 76V40h62v36z" fill="#1e293b"/><path d="M24 40h62v5H24z" fill="#94a3b8"/>
                <path d="M32 76V64h13v12zM47 76V64h13v12zM39 64V52h13v12z" fill="#d6a56a" stroke="#92602c"/>
            </svg>
            <span class="shipment-box"></span><span class="shipment-box"></span><span class="shipment-box"></span>
            <div class="shipment-truck" style="left: 78%">@include('member.partials.shipment-vehicle', ['vehicle' => 'truck', 'moving' => false])</div>
            <div class="shipment-road"></div>
        </div>
    @else
        <svg viewBox="0 0 320 96" class="warehouse-line" aria-hidden="true">
            {{-- Bahan → dicetak → outsole --}}
            @foreach (range(1, 3) as $item)
                <g class="warehouse-item">
                    <rect class="warehouse-raw" x="-14" y="60" width="28" height="8" rx="2" fill="#94a3b8"/>
                    <g class="warehouse-sole"><path d="M-17 68v-5c0-3 3-4 7-3 6 2 11 0 16-2 6-2 12 1 12 6v4z" fill="#dc2626"/><path d="M-17 66h35" stroke="#7f1d1d" stroke-width="1.500"/></g>
                </g>
            @endforeach
            {{-- Mesin cetak --}}
            <path d="M66 6h52v12H66zM68 18h6v52h-6zM110 18h6v52h-6z" fill="#475569"/>
            <circle cx="74" cy="12" r="2.500" fill="#34d399"/><path d="M82 12h28" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"/>
            <g class="warehouse-press"><path d="M88 16h8v22h-8z" fill="#94a3b8"/><path d="M76 36h32v10H76z" fill="#cbd5e1" stroke="#64748b"/></g>
            {{-- Kardus kemasan --}}
            <path d="M218 40l-10-9M282 40l10-9" stroke="#92602c" stroke-width="4" stroke-linecap="round"/>
            <path d="M218 38h64v32h-64z" fill="#d6a56a" stroke="#92602c" stroke-width="1.500"/><path d="M244 38h12v12h-12z" fill="#b98046"/>
            <text x="250" y="63" text-anchor="middle" font-size="10" font-weight="900" fill="#7f1d1d" font-family="inherit">DML</text>
            {{-- Ban berjalan --}}
            <rect x="6" y="70" width="308" height="9" rx="4.500" fill="#334155"/><path class="warehouse-belt" d="M10 74.500h300" stroke="#94a3b8" stroke-width="2" stroke-dasharray="8 10"/>
            <path d="M30 79v15M160 79v15M290 79v15" stroke="#475569" stroke-width="5"/>
        </svg>
    @endif
    <p class="mt-4 text-xs text-slate-500">{{ __('Animasi ini ilustrasi dari status pesanan, bukan kamera langsung. Perjalanan barang bisa dilacak setelah dikirim.') }}</p>
</section>
