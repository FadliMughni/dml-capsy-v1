@extends('layouts.app')

@section('title', __('Riwayat Pesanan').' · '.__('Member Portal').' - PT Duta Mitra Luhur')

@use('App\Enums\OrderStatus')
@use('App\Support\MemberText')

{{-- UC-12 — Melihat Riwayat Pesanan --}}
@section('content')
@include('member.partials.header', ['title' => __('Riwayat Pesanan')])

<section class="section pt-8 sm:pt-10">
    <div class="container-page">
        @include('member.partials.flash')

        <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end" role="search">
            <div class="flex-1">
                <label for="q" class="label">{{ __('Cari nomor pesanan / produk') }}</label>
                <input id="q" name="q" type="search" value="{{ $keyword }}" class="field" placeholder="{{ __('Contoh: PO-2026 atau seal') }}">
            </div>
            <div class="sm:w-52">
                <label for="status" class="label">{{ __('Status') }}</label>
                <select id="status" name="status" class="field">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach (OrderStatus::closed() as $status)
                        <option value="{{ $status->value }}" @selected($activeStatus === $status)>{{ __($status->label()) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">{{ __('Terapkan') }}</button>
        </form>

        <p class="mt-6 text-sm text-slate-400">
            {{ __(':count pesanan', ['count' => $orders->total()]) }}
            @if ($totalSpent) · {{ __('Total pesanan selesai') }}: <strong class="text-slate-200">{{ implode(' + ', array_map(fn ($row) => MemberText::money($row[1], $row[0]), $totalSpent)) }}</strong>@endif
        </p>

        @if ($orders->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-slate-700 px-6 py-12 text-center">
                <p class="text-lg font-bold text-white">{{ $keyword || $activeStatus ? __('Tidak ada pesanan yang cocok') : __('Belum ada riwayat pesanan') }}</p>
                <p class="mt-2 text-sm text-slate-400">{{ __('Pesanan yang sudah selesai atau dibatalkan akan tersimpan di sini.') }}</p>
                @if ($keyword || $activeStatus)
                    <a href="{{ route('member.orders.history') }}" class="btn-link mt-4">{{ __('Hapus filter') }}</a>
                @endif
            </div>
        @else
            {{-- Tabel di layar lebar, kartu di HP --}}
            <div class="mt-4 hidden overflow-hidden rounded-2xl border border-slate-800 md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-900 text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3">{{ __('No. Pesanan') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('Produk') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('Total') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('Tanggal') }}</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">{{ __('Aksi') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($orders as $order)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 font-mono font-bold text-white">{{ $order->order_number }}</td>
                                <td class="px-5 py-4 text-slate-300">{{ $order->itemsSummary() }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-white">{{ MemberText::money($order->total, $order->currency) }}</td>
                                <td class="px-5 py-4">@include('member.partials.status-badge', ['status' => $order->status])</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-400">{{ ($order->delivered_at ?? $order->cancelled_at ?? $order->updated_at)->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('member.orders.show', $order) }}" class="btn-link">{{ __('Detail') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="mt-4 space-y-3 md:hidden">
                @foreach ($orders as $order)
                    <li>
                        <a href="{{ route('member.orders.show', $order) }}" class="block rounded-2xl border border-slate-800 bg-slate-900/60 p-4">
                            <span class="flex items-start justify-between gap-3">
                                <span class="font-mono font-bold text-white">{{ $order->order_number }}</span>
                                @include('member.partials.status-badge', ['status' => $order->status])
                            </span>
                            <span class="mt-2 block text-sm text-slate-300">{{ $order->itemsSummary() }}</span>
                            <span class="mt-1 block text-sm"><strong class="text-white">{{ MemberText::money($order->total, $order->currency) }}</strong>
                                <span class="text-slate-400">· {{ ($order->delivered_at ?? $order->cancelled_at ?? $order->updated_at)->translatedFormat('d M Y') }}</span></span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
</section>
@endsection
