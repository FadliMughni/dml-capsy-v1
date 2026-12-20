@extends('layouts.backoffice')
@section('title', 'Kesiapan Barang')
@section('heading', 'Kesiapan Barang')

@use('App\Enums\OrderStatus')

{{-- UC-28 Memperbarui Status Kesiapan Barang (FR-29) --}}
@section('content')
<p class="mb-5 max-w-3xl text-sm text-slate-700">
    Pesanan yang pembayarannya sudah terkonfirmasi muncul di sini. Ubah statusnya menjadi <strong>Dalam Produksi / Persiapan Barang</strong>,
    lalu <strong>Siap Dikirim</strong> ketika barang sudah siap — Marketing otomatis mendapat notifikasi untuk mengatur pengiriman.
</p>

<nav class="mb-5 flex flex-wrap gap-2" aria-label="Filter status">
    <a href="{{ route('backoffice.gudang.readiness.index') }}" @class(['rounded-full border px-3 py-1.5 text-sm font-semibold', 'bg-slate-900 text-white border-slate-900' => ! $activeStatus, 'border-slate-300 bg-white hover:bg-slate-50' => $activeStatus])>
        Semua ({{ $counts->sum() }})
    </a>
    @foreach (OrderStatus::warehouseStatuses() as $s)
        <a href="{{ route('backoffice.gudang.readiness.index', ['status' => $s->value]) }}" @class(['rounded-full border px-3 py-1.5 text-sm font-semibold', 'bg-slate-900 text-white border-slate-900' => $activeStatus === $s, 'border-slate-300 bg-white hover:bg-slate-50' => $activeStatus !== $s])>
            {{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})
        </a>
    @endforeach
</nav>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">No. Pesanan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Produk</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status Kesiapan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Dibayar</th>
                    <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-semibold whitespace-nowrap">{{ $order->order_number }}
                            @if ($order->is_indent)<span class="ml-1 rounded bg-amber-100 px-1.5 font-sans text-[11px] font-bold text-amber-900">INDENT</span>@endif
                        </td>
                        <td class="px-4 py-3"><span class="block font-semibold">{{ $order->member->name }}</span><span class="block text-xs text-slate-600">{{ $order->member->company ?: '—' }}</span></td>
                        <td class="px-4 py-3">
                            @foreach ($order->items as $item)
                                <span class="block">{{ $item->product_name }} <span class="text-slate-600">— {{ $item->quantityLabel() }}</span></span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3">@include('backoffice.partials.status-badge', ['status' => $order->status])</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $order->payment_verified_at?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('backoffice.gudang.readiness.show', $order) }}" class="font-semibold text-red-700 hover:underline whitespace-nowrap">Perbarui<span class="sr-only"> {{ $order->order_number }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-600">Tidak ada pesanan yang perlu disiapkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
