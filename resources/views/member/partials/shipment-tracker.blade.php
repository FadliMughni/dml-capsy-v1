{{--
    Pelacakan pengiriman: posisi kendaraan mengikuti posisi terakhir yang dicatat Marketing (bukan GPS).
    Rute: truk → kapal / pesawat → truk sesuai App\Enums\ShipmentMode (pesanan dalam negeri lama: truk saja).
    Animasi & pembaruan otomatis: resources/js/shipment-tracker.js · gaya: .shipment-* di app.css
--}}
@use('App\Enums\OrderStatus')
@use('App\Enums\ShipmentMode')
@use('App\Enums\ShipmentStage')
@use('App\Support\MemberText')
@php
    $mode = $order->shipment_mode;
    $route = $mode->route();
    $events = $order->shipmentEvents();
    $latest = end($events);
    $current = $latest['index'];
    $moving = $order->status === OrderStatus::DalamPengiriman;
    $width = 100 / count($route); // lebar satu kolom rute (%)
    $position = round(($current + 0.5) * $width, 2);
    $vehicle = $route[$current]->vehicle();
    // Datang dari titik sebelumnya; bila berganti kendaraan, mulai dari batas darat dan laut/udara.
    $from = match (true) {
        $current === 0 => $position,
        $route[$current - 1]->vehicle() === $vehicle => round($position - $width, 2),
        default => round($current * $width, 2),
    };

    // Bahan "Putar ulang perjalanan": catatan terakhir tiap titik yang sudah dilewati.
    $replay = [];
    foreach (array_slice($route, 0, $current + 1) as $i => $stage) {
        $event = collect($events)->last(fn ($e) => $e['index'] === $i);
        $replay[] = [
            'x' => round(($i + 0.5) * $width, 2),
            'edge' => round($i * $width, 2), // batas dengan titik sebelumnya, tempat berganti kendaraan
            'vehicle' => $stage->vehicle(),
            'flying' => $stage === ShipmentStage::DiUdara,
            'title' => __($stage->value).($event ? ' — '.MemberText::localize($event['location']) : ''),
            'time' => $event && $event['at'] ? $event['at']->translatedFormat('l, d F Y · H:i').' '.__('WIB') : '',
        ];
    }
@endphp

<div id="pelacakan" data-shipment-tracker data-replay="{{ json_encode($replay) }}" data-position="{{ $position }}" data-from="{{ $from }}" data-vehicle="{{ $vehicle }}" data-moving="{{ $moving ? '1' : '0' }}">
    <div class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $moving ? 'border-amber-400/40 bg-amber-400/10' : 'border-emerald-400/40 bg-emerald-400/10' }}">
        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $moving ? 'text-amber-300' : 'text-emerald-300' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.14-7.5 11.25-7.5 11.25S4.5 17.64 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
        <p role="status">
            <strong class="block text-white" data-caption-title>{{ __($latest['stage']) }} — {{ MemberText::localize($latest['location']) }}</strong>
            <span class="text-slate-400" data-caption-time>{{ $latest['at']?->translatedFormat('l, d F Y · H:i') }} {{ __('WIB') }}</span>
            @if ($moving && $order->estimated_arrival)<span class="mt-1 block text-slate-300">{{ __('Perkiraan tiba di tujuan') }}: <strong class="text-white">{{ $order->estimated_arrival->translatedFormat('d F Y') }}</strong></span>@endif
        </p>
    </div>

    <div class="shipment-scene {{ $moving ? 'is-moving' : '' }}" aria-hidden="true">
        @if ($mode === ShipmentMode::Udara)
            <div class="shipment-clouds"><span></span><span></span><span></span></div>
        @endif
        @if ($order->delivered_at)
            @include('member.partials.shipment-arrival', ['done' => $order->status !== OrderStatus::Diterima])
        @endif
        <div class="shipment-truck {{ $latest['stage'] === 'Di Udara' ? 'is-flying' : '' }} {{ $vehicle === 'ship' ? 'is-sailing' : '' }}" style="left: {{ $position }}%">
            @include('member.partials.shipment-vehicle')
        </div>
        <div class="shipment-road"></div>
        @if ($mode === ShipmentMode::Laut)
            <div class="shipment-sea"></div>
        @endif
    </div>

    <ol class="relative mt-3 grid {{ count($route) === 6 ? 'grid-cols-6' : 'grid-cols-5' }}" aria-label="{{ __('Rute pengiriman') }}">
        <li class="absolute top-2 h-0.5 bg-slate-700" style="left: {{ $width / 2 }}%; right: {{ $width / 2 }}%" role="presentation" aria-hidden="true"><span class="block h-full bg-red-600" data-route-line style="width: {{ $current * 100 / (count($route) - 1) }}%"></span></li>
        @foreach ($route as $i => $stage)
            <li data-route-stop class="relative flex flex-col items-center px-0.5 text-center" @if ($i === $current) aria-current="step" @endif>
                <span class="h-4 w-4 rounded-full border-2 {{ $i <= $current ? 'border-red-600 bg-red-600' : 'border-slate-600 bg-page' }} {{ $i === $current && $moving ? 'ring-4 ring-red-600/25' : '' }}" aria-hidden="true"></span>
                <span class="mt-2 font-semibold leading-tight sm:text-xs {{ count($route) === 6 ? 'text-[10px]' : 'text-[11px]' }} {{ $i === $current ? 'text-white' : ($i < $current ? 'text-slate-300' : 'text-slate-500') }}">{{ __($i === 0 && $mode->isExport() ? 'Gudang' : $stage->shortLabel()) }}</span>
            </li>
        @endforeach
    </ol>

    @if ($current > 0)
        <div class="mt-5 text-center">
            <button type="button" class="btn btn-secondary" data-replay-toggle data-stop-label="{{ __('Hentikan') }}">
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M5 3.500v13a.8.8 0 001.200.700l10.600-6.500a.8.8 0 000-1.400L6.200 2.800A.8.8 0 005 3.500z"/></svg>
                <span>{{ __('Putar ulang perjalanan') }}</span>
            </button>
        </div>
        @foreach (collect($replay)->pluck('vehicle')->unique() as $kind)
            <template data-vehicle-template="{{ $kind }}">@include('member.partials.shipment-vehicle', ['vehicle' => $kind, 'moving' => true])</template>
        @endforeach
    @endif

    <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Riwayat perjalanan') }}</h3>
    <ol class="mt-3 space-y-3 text-sm">
        @foreach (array_reverse($events) as $event)
            <li class="flex gap-3">
                <time class="w-24 shrink-0 text-xs leading-5 text-slate-500" datetime="{{ $event['at']?->toIso8601String() }}">{{ $event['at']?->translatedFormat('d M · H:i') }}</time>
                <span class="{{ $loop->first ? 'text-white' : 'text-slate-400' }}"><strong class="font-semibold">{{ __($event['stage']) }}</strong> — {{ MemberText::localize($event['location']) }}</span>
            </li>
        @endforeach
    </ol>
    @if ($moving)
        <p class="mt-4 text-xs text-slate-500">{{ __($mode->isExport() ? 'Posisi dicatat Tim Marketing berdasarkan laporan pelayaran, maskapai, atau agen, bukan GPS langsung.' : 'Posisi dicatat Tim Marketing berdasarkan laporan armada, bukan GPS langsung.') }} {{ __('Halaman ini memeriksa posisi terbaru secara otomatis.') }}</p>
    @endif
</div>
