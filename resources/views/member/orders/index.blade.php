@extends('layouts.app')

@section('title', __('Pesanan Aktif').' · '.__('Member Portal').' - PT Duta Mitra Luhur')

@use('App\Enums\OrderStatus')
@use('App\Support\MemberText')

{{-- UC-10 — Memantau Status Pesanan --}}
@section('content')
@include('member.partials.header', ['title' => __('Pesanan Aktif')])

<section class="section pt-8 sm:pt-10">
    <div class="container-page">
        @include('member.partials.flash')

        @php($actionCount = $orders->filter(fn ($o) => $o->awaitsMember())->count())
        @if ($actionCount)
            <div class="mb-6 rounded-xl border border-amber-400/40 bg-amber-400/10 px-4 py-3 text-sm text-amber-300" role="status">
                <strong>{{ __(':count pesanan menunggu tindakan Anda', ['count' => $actionCount]) }}</strong> — {{ __('konfirmasi pesanan atau unggah bukti pembayaran.') }}
            </div>
        @endif

        @if ($orders->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-700 px-6 py-12 text-center">
                <p class="text-lg font-bold text-white">{{ __('Belum ada pesanan aktif') }}</p>
                <p class="mx-auto mt-2 max-w-lg text-sm text-slate-400">
                    {{ __('Pesanan muncul di sini setelah Tim Marketing mengonversi permintaan (LOI) Anda menjadi pesanan.') }}
                    @if ($historyCount)
                        {{ __('Pesanan yang sudah selesai ada di') }} <a href="{{ route('member.orders.history') }}" class="font-bold text-red-400 hover:underline">{{ __('Riwayat Pesanan') }}</a>.
                    @endif
                </p>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary mt-6">{{ __('Jelajahi Katalog') }}</a>
            </div>
        @else
            <ul class="grid gap-4 lg:grid-cols-2">
                @foreach ($orders as $order)
                    @php($step = $order->status->stepIndex())
                    @php($needsAction = $order->awaitsMember())
                    <li class="flex flex-col rounded-2xl border {{ $needsAction ? 'border-amber-400/50' : 'border-slate-800' }} bg-slate-900/60 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-lg font-black text-white">{{ $order->order_number }}</p>
                                <p class="text-xs text-slate-400">{{ __('Dibuat') }} {{ $order->created_at->translatedFormat('d M Y') }}</p>
                            </div>
                            @include('member.partials.status-badge', ['status' => $order->status])
                        </div>

                        <p class="mt-3 text-sm text-slate-300">{{ $order->itemsSummary() }}</p>
                        <p class="mt-1 text-sm font-bold text-white">{{ MemberText::money($order->total, $order->currency) }}</p>

                        {{-- Progres ringkas --}}
                        <div class="mt-4" aria-hidden="true">
                            <div class="flex gap-1">
                                @foreach (OrderStatus::STEPS as $i => $s)
                                    <span class="h-1.5 flex-1 rounded-full {{ $i <= $step ? 'bg-red-600' : 'bg-slate-800' }}"></span>
                                @endforeach
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-slate-400">{{ __('Langkah :step dari :total', ['step' => $step + 1, 'total' => count(OrderStatus::STEPS)]) }} — {{ __($order->memberDescription()) }}</p>

                        <div class="mt-4 flex flex-1 items-end justify-between gap-3">
                            @if ($order->payment_status === \App\Enums\PaymentStatus::Ditolak)
                                <span class="text-xs font-semibold text-red-300">{{ __('Bukti bayar ditolak — unggah ulang') }}</span>
                            @elseif ($order->isPaymentOverdue())
                                <span class="text-xs font-semibold text-red-300">{{ __('Lewat batas bayar') }}</span>
                            @elseif ($order->address_needs_review)
                                <span class="text-xs font-semibold text-amber-300">{{ __('Alamat sedang dicek') }}</span>
                            @elseif ($order->status === OrderStatus::DalamPengiriman)
                                @php($lastPosition = collect($order->shipmentEvents())->last())
                                <span class="text-xs font-semibold text-amber-300">{{ __($lastPosition['stage']) }}: {{ MemberText::localize($lastPosition['location']) }}</span>
                            @elseif ($order->is_indent)
                                <span class="text-xs font-semibold text-amber-300">{{ __('Indent') }}</span>
                            @else
                                <span></span>
                            @endif
                            @php($canPay = $order->canUploadPayment())
                            <a href="{{ route('member.orders.show', $order) }}" class="btn shrink-0 whitespace-nowrap {{ $needsAction ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                                {{ $order->status === OrderStatus::MenungguKonfirmasi && $needsAction ? ($order->hasCompleteAddress() ? __('Konfirmasi Pesanan') : __('Isi Alamat')) : ($canPay ? __('Bayar & Unggah Bukti') : ($order->status === OrderStatus::DalamPengiriman ? __('Lacak Pengiriman') : __('Lihat Detail'))) }}
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Permintaan (LOI) yang belum menjadi pesanan --}}
        <div class="mt-12">
            <h2 class="text-lg font-bold text-white">{{ __('Permintaan (LOI) yang sedang diproses') }}</h2>
            <p class="mt-1 text-sm text-slate-400">{{ __('Letter of Interest yang Anda kirim dari Daftar Permintaan saat login. Tim Marketing mengecek ketersediaan bahan ke Gudang, lalu mengonversinya menjadi pesanan setelah Anda setuju.') }}</p>

            @if ($pendingInquiries->isEmpty())
                <p class="mt-4 text-sm text-slate-500">{{ __('Tidak ada permintaan yang menunggu.') }} <a href="{{ route('catalog.index') }}" class="font-bold text-red-400 hover:underline">{{ __('Pilih produk di katalog') }}</a></p>
            @else
                <ul class="mt-4 divide-y divide-slate-800 rounded-2xl border border-slate-800">
                    @foreach ($pendingInquiries as $inquiry)
                        <li class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-mono text-sm font-bold text-white">{{ $inquiry->inquiry_number }}</p>
                                <p class="text-xs text-slate-400">{{ $inquiry->created_at->translatedFormat('d M Y H:i') }} · {{ __(':count produk', ['count' => $inquiry->items->count() ?: 1]) }} · {{ $inquiry->product_name }}</p>
                            </div>
                            <span class="text-xs font-semibold text-slate-300">{{ __($inquiry->status->label()) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
@endsection
