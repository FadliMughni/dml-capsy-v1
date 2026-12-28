@extends('layouts.app')

@section('title', __('Pesanan').' '.$order->order_number.' · '.__('Member Portal').' - PT Duta Mitra Luhur')

@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')
@use('App\Support\MemberText')

{{--
    Detail pesanan member:
    UC-08 Mengonfirmasi Pesanan · UC-09 Informasi & Unggah Bukti Pembayaran
    UC-10 Memantau Status Pesanan · UC-11 Melihat Proof of Delivery
--}}
@section('content')
@php
    $status = $order->status;
    $step = $status->stepIndex();
    $closed = $status->isClosed();
@endphp

@include('member.partials.header', ['title' => __('Detail Pesanan')])

<section class="section pt-8 sm:pt-10">
    <div class="container-page">
        <nav class="mb-5 text-sm" aria-label="Breadcrumb">
            <a href="{{ $closed ? route('member.orders.history') : route('member.orders.index') }}" class="btn-link">&larr; {{ $closed ? __('Kembali ke Riwayat Pesanan') : __('Kembali ke Pesanan Aktif') }}</a>
        </nav>

        @include('member.partials.flash')

        {{-- Ringkasan status --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Nomor Pesanan') }}</p>
                <p class="font-mono text-2xl font-black text-white sm:text-3xl">{{ $order->order_number }}</p>
                <p class="mt-1 text-sm text-slate-400">
                    {{ __('Dibuat') }} {{ $order->created_at->translatedFormat('d F Y') }}
                        @if ($order->inquiry) · {{ __('dari inquiry') }} <span class="font-mono text-slate-300">{{ $order->inquiry->inquiry_number }}</span>@endif
                </p>
            </div>
            <div class="sm:text-right">
                @include('member.partials.status-badge', ['status' => $status])
                <p class="mt-2 text-2xl font-black text-white">{{ MemberText::money($order->total, $order->currency) }}</p>
            </div>
        </div>

        {{-- UC-10: stepper status --}}
        @if ($status === OrderStatus::Dibatalkan)
            <div class="mt-6 rounded-2xl border border-red-400/40 bg-red-400/10 p-5 text-sm text-red-300" role="status">
                <p class="font-bold">{{ __('Pesanan dibatalkan') }} {{ $order->cancelled_at?->translatedFormat('d M Y H:i') }}</p>
                @if ($order->cancel_reason)<p class="mt-1">{{ __('Alasan') }}: {{ $order->cancel_reason }}</p>@endif
            </div>
        @else
            <ol class="mt-8 grid grid-cols-3 gap-y-6 sm:grid-cols-5 lg:grid-cols-9" aria-label="{{ __('Tahapan pesanan') }}">
                @foreach (OrderStatus::STEPS as $i => $s)
                    @php($state = $i < $step || $status === OrderStatus::Selesai ? 'done' : ($i === $step ? 'current' : 'todo'))
                    <li class="relative flex flex-col items-center text-center" @if ($state === 'current') aria-current="step" @endif>
                        @unless ($loop->first)
                            <span class="absolute right-1/2 top-4 h-0.5 w-full -translate-y-1/2 {{ $i <= $step ? 'bg-red-600' : 'bg-slate-800' }} {{ in_array($i, [3, 6], true) ? 'max-sm:hidden' : '' }} {{ $i === 5 ? 'sm:max-lg:hidden' : '' }}" aria-hidden="true"></span>
                        @endunless
                        <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-sm font-black
                            {{ $state === 'done' ? 'bg-red-600 text-onaccent' : ($state === 'current' ? 'bg-page text-red-400 ring-2 ring-red-500' : 'bg-slate-800 text-slate-400') }}">
                            {{ $state === 'done' ? '✓' : $i + 1 }}
                        </span>
                        <span class="mt-2 px-1 text-[11px] font-semibold leading-tight break-words {{ $state === 'todo' ? 'text-slate-500' : 'text-slate-200' }}">{{ __($s->shortLabel()) }}</span>
                        <span class="sr-only">— {{ $state === 'done' ? __('selesai') : ($state === 'current' ? __('tahap saat ini') : __('belum')) }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($status === OrderStatus::Selesai)
                @include('member.partials.order-complete')
            @else
                <p class="mt-6 rounded-xl border border-slate-800 bg-slate-900/60 px-4 py-3 text-sm text-slate-300">{{ __($order->memberDescription()) }}</p>
            @endif
        @endif

        <div class="mt-8 grid gap-8 lg:grid-cols-5">
            {{-- KOLOM UTAMA: tindakan sesuai status --}}
            <div class="space-y-8 lg:col-span-3">

                {{-- UC-08: Mengonfirmasi Pesanan --}}
                @if ($status === OrderStatus::MenungguKonfirmasi)
                    <section id="konfirmasi" class="rounded-2xl border border-amber-400/50 bg-slate-900/60 p-5 sm:p-6" aria-labelledby="judul-konfirmasi">
                        <h2 id="judul-konfirmasi" class="text-lg font-bold text-white">{{ __('Konfirmasi Pesanan') }}</h2>
                        <p class="mt-1 text-sm text-slate-400">{{ __('Periksa ringkasan pesanan di samping — produk, spesifikasi, jumlah, harga, ketentuan, dan alamat pengiriman. Jika sudah sesuai, konfirmasi pesanan.') }}</p>

                        @include('member.partials.address-check')

                        @if ($order->canConfirm())
                        <form method="POST" action="{{ route('member.orders.confirm', $order) }}" class="mt-5 space-y-4 border-t border-slate-800 pt-5">
                            @csrf
                            @if ($order->trade_term)
                                <p class="text-sm text-slate-300"><strong class="text-white">{{ $order->trade_term }}</strong> — {{ __('ongkos kirim internasional dan asuransi ditanggung pembeli, tidak termasuk dalam total di bawah.') }}</p>
                            @endif
                            <label class="flex items-start gap-3 text-sm text-slate-300">
                                <input type="checkbox" name="agree" value="1" required class="mt-0.5 h-4 w-4 shrink-0 accent-red-600">
                                <span>{{ __('Saya menyetujui pesanan senilai') }} <strong class="text-white">{{ MemberText::money($order->total, $order->currency) }}</strong> {{ __('beserta produk, spesifikasi, jumlah, ketentuan, dan alamat pengiriman yang tercantum.') }}</span>
                            </label>
                            @error('agree') <p class="text-sm text-red-400">{{ $message }}</p> @enderror
                            <button type="submit" class="btn btn-primary w-full sm:w-auto">{{ __('Konfirmasi Pesanan') }}</button>
                        </form>
                        @endif

                        <p class="mt-6 border-t border-slate-800 pt-4 text-sm text-slate-400">
                            {{ __('Ada yang tidak sesuai?') }} <a href="https://wa.me/{{ $companyProfile->whatsappNumber() }}?text={{ rawurlencode(__('Halo Tim Marketing PT Duta Mitra Luhur, saya ingin membahas pesanan :order.', ['order' => $order->order_number])) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-300 hover:underline">{{ __('Hubungi Tim Marketing via WhatsApp') }}</a> {{ __('sebelum mengonfirmasi.') }}
                        </p>
                    </section>
                @endif

                {{-- Menunggu tagihan --}}
                @if ($status === OrderStatus::Terkonfirmasi)
                    <section class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-6">
                        <h2 class="text-lg font-bold text-white">{{ __('Menunggu tagihan pembayaran') }}</h2>
                        <p class="mt-1 text-sm text-slate-400">{{ __('Terima kasih, pesanan sudah Anda konfirmasi :date. Tim Marketing akan mencatat ketentuan pemenuhan dan menerbitkan tagihan; Anda akan menerima notifikasi.', ['date' => $order->confirmed_at?->translatedFormat('d M Y H:i')]) }}</p>
                    </section>
                @endif

                {{-- UC-10: barang masih di gudang --}}
                @if (in_array($status, [OrderStatus::DalamProduksi, OrderStatus::SiapDikirim], true))
                    @include('member.partials.warehouse-scene')
                @endif

                {{-- UC-10: pelacakan pengiriman --}}
                @if ($order->shipped_at)
                    <section class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-6" aria-labelledby="judul-kirim">
                        <h2 id="judul-kirim" class="mb-4 text-lg font-bold text-white">{{ __('Pelacakan Pengiriman') }}</h2>
                        @include('member.partials.shipment-tracker')
                        <dl class="mt-6 grid gap-x-6 gap-y-3 border-t border-slate-800 pt-5 text-sm sm:grid-cols-2">
                            <div><dt class="text-slate-400">{{ __($order->shipment_mode->carrierLabel()) }}</dt><dd class="font-semibold text-white">{{ $order->courier }}</dd></div>
                            <div><dt class="text-slate-400">{{ __($order->shipment_mode->documentLabel()) }}</dt><dd class="font-mono font-semibold text-white">{{ $order->tracking_number ?: '—' }}</dd></div>
                            @if ($order->container_number)<div><dt class="text-slate-400">{{ __('No. kontainer') }}</dt><dd class="font-mono font-semibold text-white">{{ $order->container_number }}</dd></div>@endif
                            <div><dt class="text-slate-400">{{ __('Tanggal kirim') }}</dt><dd class="font-semibold text-white">{{ $order->shipped_at->translatedFormat('d M Y H:i') }}</dd></div>
                            <div><dt class="text-slate-400">{{ __('Alamat') }}</dt><dd class="whitespace-pre-line text-slate-200">{{ $order->fullAddress() }}</dd></div>
                        </dl>
                    </section>
                @endif

                {{-- UC-09: Informasi Pembayaran & Unggah Bukti (FR-11) --}}
                @if ($order->invoice_issued_at)
                    <section id="pembayaran" class="rounded-2xl border {{ $order->canUploadPayment() ? 'border-amber-400/50' : 'border-slate-800' }} bg-slate-900/60 p-5 sm:p-6" aria-labelledby="judul-pembayaran">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="judul-pembayaran" class="text-lg font-bold text-white">{{ __('Informasi Pembayaran') }}</h2>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $order->payment_status->publicBadgeClasses() }}">{{ __($order->payment_status->label()) }}</span>
                        </div>

                        @if ($order->payment_status === PaymentStatus::Ditolak)
                            <div class="mt-4 rounded-xl border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm text-red-300" role="alert">
                                <p class="font-bold">{{ __('Bukti pembayaran sebelumnya ditolak') }}</p>
                                <p class="mt-1">{{ $order->payment_rejection_note }}</p>
                            </div>
                        @endif

                        <dl class="mt-4 divide-y divide-slate-800 rounded-xl border border-slate-800 text-sm">
                            <div class="flex items-center justify-between gap-4 px-4 py-3"><dt class="text-slate-400">{{ __('Nominal tagihan') }}</dt>
                                <dd class="flex items-center gap-2 text-right">
                                    <span class="text-base font-black text-white">{{ MemberText::money($order->total, $order->currency) }}</span>
                                    @if ($order->canUploadPayment())<button type="button" class="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-300 hover:text-white" data-copy="{{ $order->currency->toInput($order->total) }}">{{ __('Salin') }}</button>@endif
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-400">{{ __('Batas pembayaran') }}</dt>
                                <dd class="text-right font-semibold {{ $order->isPaymentOverdue() ? 'text-red-300' : 'text-white' }}">
                                    {{ $order->payment_due_date?->translatedFormat('l, d F Y') ?? '—' }}
                                    @if ($order->isPaymentOverdue())<span class="block text-xs">{{ __('Sudah lewat — segera hubungi Tim Marketing') }}</span>@endif
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-400">{{ __('Bank tujuan') }}</dt><dd class="text-right font-semibold text-white">{{ $payment['bank_name'] }}</dd></div>
                            @isset ($payment['swift_code'])<div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-400">{{ __('Kode SWIFT') }}</dt><dd class="text-right font-mono font-semibold text-white">{{ $payment['swift_code'] }}</dd></div>@endisset
                            <div class="flex items-center justify-between gap-4 px-4 py-3"><dt class="text-slate-400">{{ __('Nomor rekening') }}</dt>
                                <dd class="flex items-center gap-2 text-right">
                                    <span class="font-mono text-base font-black text-white">{{ $payment['account_number'] }}</span>
                                    <button type="button" class="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-300 hover:text-white" data-copy="{{ preg_replace('/\D/', '', $payment['account_number']) }}">{{ __('Salin') }}</button>
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-400">{{ __('Atas nama') }}</dt><dd class="text-right font-semibold text-white">{{ $payment['account_holder'] }}</dd></div>
                        </dl>
                        @if ($order->payment_terms)
                            <p class="mt-3 text-sm text-slate-300"><span class="font-semibold text-white">{{ __('Ketentuan pembayaran') }}:</span> {{ $order->payment_terms }}</p>
                        @endif
                        <p class="mt-2 text-xs text-slate-500">{{ __('Cantumkan nomor :order pada berita transfer.', ['order' => $order->order_number]) }}@if ($payment['is_example']) {{ __('(Rekening contoh untuk versi demo.)') }}@endif</p>

                        @if ($order->canUploadPayment())
                            <form method="POST" action="{{ route('member.orders.payment', $order) }}" enctype="multipart/form-data" class="mt-6 space-y-4 border-t border-slate-800 pt-6">
                                @csrf
                                <h3 class="font-bold text-white">{{ __('Unggah bukti pembayaran') }}</h3>
                                <div>
                                    <label for="payment_proof" class="label">{{ __('Foto / PDF bukti transfer') }} <span class="text-red-400">*</span></label>
                                    <input id="payment_proof" name="payment_proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required
                                           class="field file:mr-3 file:rounded-md file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-200"
                                           aria-describedby="payment_proof-help" @error('payment_proof') aria-invalid="true" @enderror>
                                    <p id="payment_proof-help" class="mt-1 text-xs text-slate-500">{{ __('JPG, PNG, WEBP, atau PDF. Maksimal 2 MB.') }}</p>
                                    @error('payment_proof') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="payment_sender_name" class="label">{{ __('Nama pemilik rekening pengirim') }} <span class="text-red-400">*</span></label>
                                        <input id="payment_sender_name" name="payment_sender_name" value="{{ old('payment_sender_name', auth()->user()->company ?: auth()->user()->name) }}" maxlength="150" required class="field"
                                               @error('payment_sender_name') aria-invalid="true" @enderror>
                                        @error('payment_sender_name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="payment_transfer_date" class="label">{{ __('Tanggal transfer') }} <span class="text-red-400">*</span></label>
                                        <input id="payment_transfer_date" name="payment_transfer_date" type="date" value="{{ old('payment_transfer_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="field"
                                               @error('payment_transfer_date') aria-invalid="true" @enderror>
                                        @error('payment_transfer_date') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-full sm:w-auto">{{ __('Kirim Bukti Pembayaran') }}</button>
                            </form>
                        @elseif ($order->payment_proof_path)
                            <dl class="mt-5 grid gap-x-6 gap-y-3 border-t border-slate-800 pt-5 text-sm sm:grid-cols-2">
                                <div><dt class="text-slate-400">{{ __('Bukti diunggah') }}</dt><dd class="font-semibold text-white">{{ $order->payment_uploaded_at?->translatedFormat('d M Y H:i') }}</dd></div>
                                <div><dt class="text-slate-400">{{ __('Pengirim') }}</dt><dd class="font-semibold text-white">{{ $order->payment_sender_name }} · {{ $order->payment_transfer_date?->translatedFormat('d M Y') }}</dd></div>
                                <div class="sm:col-span-2"><dt class="text-slate-400">{{ __('Status verifikasi') }}</dt>
                                    <dd class="font-semibold {{ $order->payment_verified_at ? 'text-emerald-300' : 'text-amber-300' }}">
                                        {{ $order->payment_verified_at ? __('Terverifikasi').' '.$order->payment_verified_at->translatedFormat('d M Y H:i') : __('Sedang diperiksa Tim Marketing') }}
                                    </dd>
                                </div>
                            </dl>
                            <a href="{{ route('member.orders.file', [$order, 'bukti-bayar']) }}" target="_blank" rel="noopener" class="btn-link mt-4">{{ __('Lihat bukti pembayaran') }} ↗</a>
                        @endif
                    </section>
                @endif

                {{-- UC-11: Proof of Delivery --}}
                @if ($order->pod_receiver_name)
                    <section id="proof-of-delivery" class="rounded-2xl border border-emerald-400/40 bg-slate-900/60 p-5 sm:p-6" aria-labelledby="judul-pod">
                        <h2 id="judul-pod" class="text-lg font-bold text-white">{{ __('Proof of Delivery') }}</h2>
                        <p class="mt-1 text-sm text-slate-400">{{ __('Bukti bahwa barang telah diterima di lokasi Anda.') }}</p>
                        <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                            <div><dt class="text-slate-400">{{ __('Diterima oleh') }}</dt><dd class="font-semibold text-white">{{ $order->pod_receiver_name }}</dd></div>
                            <div><dt class="text-slate-400">{{ __('Tanggal penerimaan') }}</dt><dd class="font-semibold text-white">{{ $order->delivered_at?->translatedFormat('l, d F Y · H:i') }}</dd></div>
                            @if ($order->pod_notes)
                                <div class="sm:col-span-2"><dt class="text-slate-400">{{ __('Catatan') }}</dt><dd class="text-slate-200">{{ $order->pod_notes }}</dd></div>
                            @endif
                        </dl>
                        @if ($order->hasFile('bukti-terima'))
                            @php($podUrl = route('member.orders.file', [$order, 'bukti-terima']))
                            @if ($order->fileIsPdf('bukti-terima'))
                                <a href="{{ $podUrl }}" target="_blank" rel="noopener" class="btn btn-secondary mt-5">{{ __('Buka dokumen bukti penerimaan (PDF)') }} ↗</a>
                            @else
                                <a href="{{ $podUrl }}" target="_blank" rel="noopener" class="mt-5 block overflow-hidden rounded-xl border border-slate-800">
                                    <img src="{{ $podUrl }}" alt="{{ __('Foto bukti penerimaan pesanan') }} {{ $order->order_number }}" class="max-h-96 w-full bg-white object-contain" loading="lazy">
                                </a>
                                <p class="mt-2 text-xs text-slate-500">{{ __('Klik foto untuk memperbesar.') }}</p>
                            @endif
                        @endif
                    </section>
                @endif

                {{-- UC-10: linimasa status --}}
                <section aria-labelledby="judul-linimasa">
                    <h2 id="judul-linimasa" class="text-lg font-bold text-white">{{ __('Linimasa Pesanan') }}</h2>
                    <ol class="mt-4 space-y-5 border-l-2 border-slate-800 pl-5">
                        @foreach ($order->histories->reverse() as $history)
                            <li class="relative">
                                <span class="absolute -left-[1.6rem] top-1 h-3 w-3 rounded-full {{ $loop->first ? 'bg-red-600 ring-4 ring-red-600/20' : 'bg-slate-600' }}" aria-hidden="true"></span>
                                <p class="text-sm font-bold {{ $loop->first ? 'text-white' : 'text-slate-300' }}">{{ __($history->status->label()) }}</p>
                                <p class="text-xs text-slate-500"><time datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->translatedFormat('d M Y · H:i') }}</time></p>
                                @if ($history->note)<p class="mt-1 text-sm text-slate-400">{{ MemberText::localize($history->note) }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            {{-- KOLOM SAMPING: rincian pesanan --}}
            <aside class="lg:col-span-2">
                <section class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-6 lg:sticky lg:top-24" aria-labelledby="judul-rincian">
                    <h2 id="judul-rincian" class="text-lg font-bold text-white">{{ __('Rincian Pesanan') }}</h2>
                    <ul class="mt-4 divide-y divide-slate-800 text-sm">
                        @foreach ($order->items as $item)
                            <li class="py-3">
                                <p class="font-semibold text-white">{{ $item->product_name }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $item->quantityLabel() }} × {{ MemberText::money($item->unit_price, $order->currency) }}
                                    @if ($item->size) · {{ $item->size }}@endif
                                    @if ($item->variant) · {{ $item->variant }}@endif
                                </p>
                                <p class="mt-0.5 text-right font-semibold text-slate-200">{{ MemberText::money($item->line_total, $order->currency) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-2 space-y-2 border-t border-slate-800 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-400">{{ __('Subtotal') }}</dt><dd class="text-slate-200">{{ MemberText::money($order->subtotal, $order->currency) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">{{ __('Ongkos kirim') }}</dt><dd class="text-slate-200">{{ match (true) {
                            $order->shipping_cost > 0 => MemberText::money($order->shipping_cost, $order->currency),
                            $order->trade_term !== null => __('Ditanggung pembeli'),
                            default => __('Gratis'),
                        } }}</dd></div>
                        <div class="flex justify-between border-t border-slate-800 pt-2 text-base"><dt class="font-bold text-white">{{ __('Total') }}</dt><dd class="font-black text-white">{{ MemberText::money($order->total, $order->currency) }}</dd></div>
                    </dl>

                    @if ($order->trade_term)
                        <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Syarat pengiriman') }}</h3>
                        <p class="mt-1 text-sm font-semibold text-white">{{ $order->trade_term }}</p>
                        <p class="mt-1 text-sm text-slate-300">{{ $order->tradeTermNote() }}</p>
                    @endif
                    @if ($order->fullAddress() !== '')
                        <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Alamat pengiriman') }}</h3>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-300">{{ $order->fullAddress() }}</p>
                        @if ($order->destination_port)<p class="mt-1 text-sm text-slate-400">{{ __($order->shipment_mode->portLabel()) }}: {{ $order->destination_port }}</p>@endif
                    @endif
                    @if ($order->is_indent)
                        <p class="mt-6 rounded-lg border border-amber-400/40 bg-amber-400/10 px-3 py-2 text-sm text-amber-300"><strong>{{ __('Pesanan indent') }}</strong> — {{ __('bahan menyusul') }}{{ $order->indent_estimate ? ', '.__('estimasi').' '.$order->indent_estimate : '' }}.</p>
                    @endif
                    @if ($order->terms)
                        <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Ketentuan yang disepakati') }}</h3>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-300">{{ $order->terms }}</p>
                    @endif
                    @if ($order->fulfillment_terms)
                        <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Ketentuan pemenuhan') }}</h3>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-300">{{ $order->fulfillment_terms }}</p>
                    @endif
                </section>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
        var label = button.textContent;
        navigator.clipboard && navigator.clipboard.writeText(button.dataset.copy).then(function () {
            button.textContent = @json(__('Tersalin')) + ' ✓';
            setTimeout(function () { button.textContent = label; }, 1500);
        });
    });
});
</script>
@endpush
