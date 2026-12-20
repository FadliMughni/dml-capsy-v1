@extends('layouts.backoffice')
@section('title', 'Kesiapan Barang '.$order->order_number)
@section('heading', 'Pembaruan Kesiapan Barang')

@use('App\Enums\OrderStatus')

@section('content')
<nav class="text-sm mb-4" aria-label="Breadcrumb">
    <a href="{{ route('backoffice.gudang.readiness.index') }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke daftar kesiapan barang</a>
</nav>

<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-6">
    <div>
        <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide">Nomor Pesanan</p>
        <p class="font-mono text-xl sm:text-2xl font-extrabold">{{ $order->order_number }}</p>
        <p class="text-sm text-slate-700">{{ $order->member->name }}{{ $order->member->company ? ' · '.$order->member->company : '' }}@if ($order->inquiry) · inquiry {{ $order->inquiry->inquiry_number }}@endif</p>
    </div>
    <div class="sm:ml-auto">@include('backoffice.partials.status-badge', ['status' => $order->status])</div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="barang">
            <h2 id="barang" class="font-bold mb-4">Barang yang Disiapkan</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($order->items as $item)
                    <li class="py-3 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <span><strong>{{ $item->product_name }}</strong>
                            <span class="block text-xs text-slate-600">{{ collect([$item->size, $item->variant])->filter()->join(' · ') ?: '—' }}</span></span>
                        <span class="font-semibold whitespace-nowrap">{{ $item->quantityLabel() }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 grid gap-3 border-t border-slate-200 pt-4 text-sm sm:grid-cols-2">
                @if ($order->is_indent)<div><dt class="text-slate-600">Indent — estimasi bahan</dt><dd class="font-semibold text-amber-900">{{ $order->indent_estimate ?: '—' }}</dd></div>@endif
                @if ($order->fulfillment_terms)<div class="sm:col-span-2"><dt class="text-slate-600">Ketentuan pemenuhan</dt><dd class="whitespace-pre-line">{{ $order->fulfillment_terms }}</dd></div>@endif
                @if ($order->terms)<div class="sm:col-span-2"><dt class="text-slate-600">Ketentuan yang disepakati</dt><dd class="whitespace-pre-line">{{ $order->terms }}</dd></div>@endif
            </dl>
        </section>

        @include('backoffice.partials.order-history', ['histories' => $order->histories])
    </div>

    <aside>
        <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="aksi">
            <h2 id="aksi" class="font-bold mb-3">Status Kesiapan</h2>
            @switch($order->status)
                @case(OrderStatus::PembayaranTerkonfirmasi)
                    <p class="text-sm text-slate-700 mb-4">Pembayaran sudah terkonfirmasi. Mulai produksi / persiapan barang.</p>
                    <form method="POST" action="{{ route('backoffice.gudang.readiness.start', $order) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold px-4 py-2.5 text-sm">Tandai Dalam Persiapan</button>
                    </form>
                    @break
                @case(OrderStatus::DalamProduksi)
                    <p class="text-sm text-slate-700 mb-4">Setelah barang selesai diproduksi, dicek, dan dikemas, tandai siap dikirim.</p>
                    <form method="POST" action="{{ route('backoffice.gudang.readiness.ready', $order) }}" class="space-y-3" onsubmit="return confirm('Barang pesanan {{ $order->order_number }} sudah siap dikirim?');">
                        @csrf
                        <label for="ready_note" class="block text-sm font-semibold">Catatan <span class="font-normal text-slate-600">(opsional)</span></label>
                        <textarea id="ready_note" name="ready_note" rows="2" maxlength="500" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: dikemas 12 karton, berat total 85 kg."></textarea>
                        <button type="submit" class="w-full rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-4 py-2.5 text-sm">Tandai Siap Dikirim</button>
                    </form>
                    @break
                @case(OrderStatus::SiapDikirim)
                    <p class="text-sm font-semibold text-emerald-800">Barang siap dikirim sejak {{ $order->ready_at?->translatedFormat('d M Y H:i') }}. Marketing akan mencatat pengiriman.</p>
                    @break
                @default
                    <p class="text-sm text-slate-700">Pesanan ini tidak lagi ditangani Gudang (status: {{ $order->status->label() }}).</p>
            @endswitch
        </section>
    </aside>
</div>
@endsection
