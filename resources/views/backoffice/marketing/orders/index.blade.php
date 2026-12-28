@extends('layouts.backoffice')
@section('title', 'Pesanan Member')
@section('heading', 'Pesanan Member')


@section('content')
@php
    $alerts = array_filter([
    [$toInvoice, 'pesanan terkonfirmasi menunggu tagihan', ['status' => 'Pesanan Terkonfirmasi'], 'border-cyan-300 bg-cyan-50 text-cyan-900 hover:bg-cyan-100'],
    [$paymentToVerify, 'bukti pembayaran menunggu verifikasi', ['pembayaran' => 'Menunggu Verifikasi'], 'border-orange-300 bg-orange-50 text-orange-900 hover:bg-orange-100'],
    [$readyToShip, 'pesanan siap dikirim dari Gudang', ['status' => 'Siap Dikirim'], 'border-violet-300 bg-violet-50 text-violet-900 hover:bg-violet-100'],
], fn ($a) => $a[0] > 0);
@endphp
@if ($alerts)
    <div class="mb-5 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($alerts as [$count, $label, $query, $classes])
            <a href="{{ route('backoffice.marketing.orders.index', $query) }}" class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm {{ $classes }}">
                <span><strong>{{ $count }}</strong> {{ $label }}</span><span class="font-semibold">&rarr;</span>
            </a>
        @endforeach
    </div>
@endif

<form method="GET" action="{{ route('backoffice.marketing.orders.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 grid gap-3 sm:grid-cols-[1fr_16rem_auto] items-end" role="search">
    <div>
        <label for="q" class="block text-sm font-semibold mb-1">Cari</label>
        <input id="q" name="q" type="search" value="{{ $keyword }}" placeholder="No. pesanan, no. LOI, nama member, produk…"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-600">
    </div>
    <div>
        <label for="status" class="block text-sm font-semibold mb-1">Status</label>
        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-600">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($activeStatus === $status)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-2">
        <button type="submit" class="rounded-lg bg-red-700 hover:bg-red-800 text-white font-semibold px-4 py-2 text-sm">Terapkan</button>
        @if ($keyword !== '' || $activeStatus)
            <a href="{{ route('backoffice.marketing.orders.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">Reset</a>
        @endif
    </div>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-5 py-3 border-b border-slate-200 text-sm text-slate-700">
        Menampilkan {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} pesanan.
        <span class="text-slate-600">Pesanan baru dibuat dengan mengonversi inquiry (tombol “Konversi menjadi Pesanan” di detail inquiry).</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">No. Pesanan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Produk</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Total</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-semibold whitespace-nowrap">{{ $order->order_number }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $order->created_at->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="block font-semibold">{{ $order->member->name }}</span>
                            <span class="block text-xs text-slate-600">{{ $order->member->company ?: '—' }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $order->itemsSummary() }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold">{{ $order->money($order->total) }}</td>
                        <td class="px-4 py-3">@include('backoffice.partials.status-badge', ['status' => $order->status])
                            <span class="mt-1 block text-xs text-slate-600">Bayar: {{ $order->payment_status->label() }}{{ $order->is_indent ? " · Indent" : "" }}</span>
                            @if ($order->address_needs_review)<span class="mt-1 block text-xs font-semibold text-amber-900">Alamat baru — cek ongkir</span>@endif</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('backoffice.marketing.orders.show', $order) }}" class="font-semibold text-red-700 hover:underline whitespace-nowrap">Detail<span class="sr-only"> {{ $order->order_number }}</span></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-600">Belum ada pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
