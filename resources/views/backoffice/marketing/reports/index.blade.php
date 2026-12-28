@extends('layouts.backoffice')
@section('title', 'Rekapitulasi & Laporan')
@section('heading', 'Rekapitulasi & Laporan Pesanan')
@use('App\Enums\Currency')

{{-- UC-24 Melihat Rekapitulasi dan Laporan Pesanan (FR-26) --}}
@section('content')
@php($query = ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()] + ($activeStatus ? ['status' => $activeStatus->value] : []))

<form method="GET" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 grid gap-3 sm:grid-cols-[repeat(3,minmax(0,1fr))_auto_auto] items-end">
    <div>
        <label for="dari" class="block text-sm font-semibold mb-1">Dari tanggal</label>
        <input id="dari" name="dari" type="date" value="{{ $from->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="sampai" class="block text-sm font-semibold mb-1">Sampai tanggal</label>
        <input id="sampai" name="sampai" type="date" value="{{ $to->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="status" class="block text-sm font-semibold mb-1">Status pesanan</label>
        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Semua status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected($activeStatus === $s)>{{ $s->label() }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="rounded-lg bg-red-700 hover:bg-red-800 text-white font-semibold px-4 py-2 text-sm">Tampilkan</button>
    <a href="{{ route('backoffice.marketing.reports.export', $query) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 text-center">Unduh CSV</a>
</form>

<p class="mb-4 text-sm text-slate-700">Periode <strong>{{ $from->translatedFormat('d M Y') }}</strong> – <strong>{{ $to->translatedFormat('d M Y') }}</strong></p>

@php($money = fn (array $totals) => $totals ? array_map(fn ($row) => $row[0]->format($row[1]), $totals) : Currency::Dolar->format(0))
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5 mb-6">
    @foreach ([
        ['Inquiry masuk', number_format($inquiryTotal, 0, ',', '.'), null],
        ['Pesanan dibuat', number_format($orderTotal, 0, ',', '.'), $conversionRate !== null ? 'Konversi '.str_replace('.', ',', $conversionRate).'% dari inquiry' : null],
        ['Nilai pesanan', $money($orderValue), 'tidak termasuk pesanan batal'],
        ['Pembayaran diterima', $money($paidValue), 'diverifikasi pada periode ini'],
        ['Rata-rata waktu pemenuhan', $avgFulfillmentDays !== null ? str_replace('.', ',', $avgFulfillmentDays).' hari' : '—', $deliveredCount.' pesanan diterima'],
    ] as [$label, $value, $hint])
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $label }}</p>
            <p class="mt-1 text-xl font-extrabold">@foreach ((array) $value as $line)<span class="block">{{ $line }}</span>@endforeach</p>
            @if ($hint)<p class="mt-0.5 text-xs text-slate-600">{{ $hint }}</p>@endif
        </div>
    @endforeach
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-6">
    @foreach ([['Inquiry per status', $inquirySummary, $inquiryTotal], ['Pesanan per status', $orderSummary, $orderTotal]] as [$title, $summary, $total])
        <section class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-bold mb-3">{{ $title }}</h2>
            <ul class="grid grid-cols-[auto_1fr_2.5rem] items-center gap-x-3 gap-y-2 text-sm">
                @foreach ($summary as $row)
                    <li class="contents">
                        <span>@include('backoffice.partials.status-badge', ['status' => $row['status']])</span>
                        <span class="h-2 rounded-full bg-slate-100" aria-hidden="true"><span class="block h-2 rounded-full bg-red-600" style="width: {{ $total ? round($row['total'] / $total * 100) : 0 }}%"></span></span>
                        <span class="text-right font-semibold tabular-nums">{{ $row['total'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>

<section class="bg-white rounded-xl border border-slate-200 overflow-hidden" aria-labelledby="riwayat-transaksi">
    <h2 id="riwayat-transaksi" class="font-bold px-5 pt-5 pb-3">Riwayat Transaksi</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">No. Pesanan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Total</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Waktu Pemenuhan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-semibold whitespace-nowrap"><a href="{{ route('backoffice.marketing.orders.show', $order) }}" class="text-red-700 hover:underline">{{ $order->order_number }}</a></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $order->created_at->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3">{{ $order->member?->name }}<span class="block text-xs text-slate-600">{{ $order->member?->company }}</span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold">{{ $order->money($order->total) }}</td>
                        <td class="px-4 py-3">@include('backoffice.partials.status-badge', ['status' => $order->status])</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $order->fulfillmentDays() !== null ? str_replace('.', ',', $order->fulfillmentDays()).' hari' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-600">Tidak ada pesanan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
