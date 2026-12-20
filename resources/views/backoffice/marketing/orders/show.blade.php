@extends('layouts.backoffice')
@section('title', 'Pesanan '.$order->order_number)
@section('heading', 'Detail Pesanan')

@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')
@use('App\Models\Order')

@php
    $status = $order->status;
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-600';
    $btnPrimary = 'w-full rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold px-4 py-2.5 text-sm';
    $btnGreen = 'w-full rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-4 py-2.5 text-sm';
@endphp

@section('content')
<nav class="text-sm mb-4" aria-label="Breadcrumb">
    <a href="{{ route('backoffice.marketing.orders.index') }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke daftar pesanan</a>
</nav>

<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-6">
    <div>
        <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide">Nomor Pesanan</p>
        <p class="font-mono text-xl sm:text-2xl font-extrabold">{{ $order->order_number }}
            @if ($order->is_indent)<span class="ml-2 align-middle rounded-full bg-amber-100 px-2 py-0.5 font-sans text-xs font-bold text-amber-900 ring-1 ring-amber-300">INDENT</span>@endif
        </p>
        <p class="text-sm text-slate-700">
            Dibuat {{ $order->created_at->translatedFormat('d F Y · H:i') }} oleh {{ $order->creator?->name ?? '—' }}
            @if ($order->inquiry) · dikonversi dari <a href="{{ route('backoffice.marketing.inquiries.show', $order->inquiry) }}" class="font-mono font-semibold text-red-700 hover:underline">{{ $order->inquiry->inquiry_number }}</a>@endif
        </p>
    </div>
    <div class="sm:ml-auto sm:text-right space-y-1">
        <div>@include('backoffice.partials.status-badge', ['status' => $status])</div>
        <div class="text-xs text-slate-600">Pembayaran: @include('backoffice.partials.status-badge', ['status' => $order->payment_status])</div>
        <p class="text-xl font-extrabold">{{ Order::rupiah($order->total) }}</p>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="data-member">
            <div class="flex items-center justify-between mb-4">
                <h2 id="data-member" class="font-bold">Member</h2>
                <a href="{{ route('backoffice.marketing.members.show', $order->member) }}" class="text-sm font-semibold text-red-700 hover:underline">Data member →</a>
            </div>
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div><dt class="text-slate-600">Nama</dt><dd class="font-semibold">{{ $order->member->name }}</dd></div>
                <div><dt class="text-slate-600">Perusahaan</dt><dd class="font-semibold">{{ $order->member->company ?: '—' }}</dd></div>
                <div><dt class="text-slate-600">WhatsApp</dt><dd class="font-semibold">{{ $order->member->phone ?: '—' }}</dd></div>
                <div><dt class="text-slate-600">Email</dt><dd class="font-semibold break-all">{{ $order->member->email }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-600">Alamat pengiriman</dt><dd class="whitespace-pre-line">{{ $order->shipping_address ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="bg-white rounded-xl border border-slate-200 overflow-hidden" aria-labelledby="data-produk">
            <div class="flex items-center justify-between px-5 pt-5 pb-3">
                <h2 id="data-produk" class="font-bold">Rincian Pesanan</h2>
                @if ($status === OrderStatus::MenungguKonfirmasi)
                    <a href="{{ route('backoffice.marketing.orders.edit', $order) }}" class="text-sm font-semibold text-red-700 hover:underline">Ubah detail</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-semibold">Produk</th>
                            <th scope="col" class="px-4 py-2 font-semibold text-right">Jumlah</th>
                            <th scope="col" class="px-4 py-2 font-semibold text-right">Harga</th>
                            <th scope="col" class="px-4 py-2 font-semibold text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-4 py-3 min-w-56"><span class="font-semibold">{{ $item->product_name }}</span>
                                    <span class="block text-xs text-slate-600">{{ collect([$item->size, $item->variant])->filter()->join(' · ') ?: '—' }}</span></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $item->quantityLabel() }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ Order::rupiah($item->unit_price) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold">{{ Order::rupiah($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-slate-200">
                        <tr><td colspan="3" class="px-4 py-2 text-right text-slate-600">Subtotal</td><td class="px-4 py-2 text-right">{{ Order::rupiah($order->subtotal) }}</td></tr>
                        <tr><td colspan="3" class="px-4 py-2 text-right text-slate-600">Ongkos kirim</td><td class="px-4 py-2 text-right">{{ Order::rupiah($order->shipping_cost) }}</td></tr>
                        <tr><td colspan="3" class="px-4 py-2 text-right font-bold">Total</td><td class="px-4 py-2 text-right font-extrabold">{{ Order::rupiah($order->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>
            <dl class="px-5 py-4 border-t border-slate-200 grid gap-3 text-sm sm:grid-cols-2">
                @if ($order->is_indent)<div><dt class="text-slate-600">Indent — estimasi bahan</dt><dd class="font-semibold">{{ $order->indent_estimate ?: '—' }}</dd></div>@endif
                @if ($order->terms)<div class="sm:col-span-2"><dt class="text-slate-600">Ketentuan yang disepakati</dt><dd class="whitespace-pre-line">{{ $order->terms }}</dd></div>@endif
                @if ($order->fulfillment_terms)<div class="sm:col-span-2"><dt class="text-slate-600">Ketentuan pemenuhan</dt><dd class="whitespace-pre-line">{{ $order->fulfillment_terms }}</dd></div>@endif
                @if ($order->invoice_issued_at)
                    <div><dt class="text-slate-600">Tagihan diterbitkan</dt><dd class="font-semibold">{{ $order->invoice_issued_at->translatedFormat('d M Y H:i') }}</dd></div>
                    <div><dt class="text-slate-600">Jatuh tempo</dt><dd class="font-semibold {{ $order->isPaymentOverdue() ? 'text-red-700' : '' }}">{{ $order->payment_due_date?->translatedFormat('d M Y') }}</dd></div>
                    @if ($order->payment_terms)<div class="sm:col-span-2"><dt class="text-slate-600">Ketentuan pembayaran</dt><dd class="whitespace-pre-line">{{ $order->payment_terms }}</dd></div>@endif
                @endif
            </dl>
        </section>

        @if ($order->payment_proof_path)
            <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="data-bayar">
                <h2 id="data-bayar" class="font-bold mb-4">Bukti Pembayaran</h2>
                <dl class="grid sm:grid-cols-3 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-slate-600">Pengirim</dt><dd class="font-semibold">{{ $order->payment_sender_name }}</dd></div>
                    <div><dt class="text-slate-600">Tanggal transfer</dt><dd class="font-semibold">{{ $order->payment_transfer_date?->translatedFormat('d M Y') }}</dd></div>
                    <div><dt class="text-slate-600">Diunggah</dt><dd class="font-semibold">{{ $order->payment_uploaded_at?->translatedFormat('d M Y H:i') }}</dd></div>
                    @if ($order->payment_verified_at)
                        <div class="sm:col-span-3"><dt class="text-slate-600">Diverifikasi</dt><dd class="font-semibold text-emerald-800">{{ $order->payment_verified_at->translatedFormat('d M Y H:i') }} oleh {{ $order->paymentVerifier?->name }}</dd></div>
                    @endif
                    @if ($order->payment_status === PaymentStatus::Ditolak)
                        <div class="sm:col-span-3"><dt class="text-slate-600">Ditolak</dt><dd class="font-semibold text-red-800">{{ $order->payment_rejection_note }}</dd></div>
                    @endif
                </dl>
                @php($proofUrl = route('backoffice.marketing.orders.file', [$order, 'bukti-bayar']))
                @if ($order->fileIsPdf('bukti-bayar'))
                    <a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="mt-4 inline-block font-semibold text-red-700 hover:underline">Buka bukti pembayaran (PDF) ↗</a>
                @else
                    <a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="mt-4 block max-w-md overflow-hidden rounded-lg border border-slate-200">
                        <img src="{{ $proofUrl }}" alt="Bukti pembayaran {{ $order->order_number }}" class="w-full object-contain bg-slate-50 max-h-96" loading="lazy">
                    </a>
                @endif
            </section>
        @endif

        @if ($order->shipped_at)
            <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="data-kirim">
                <h2 id="data-kirim" class="font-bold mb-4">Pengiriman</h2>
                <dl class="grid sm:grid-cols-3 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-slate-600">Tanggal kirim</dt><dd class="font-semibold">{{ $order->shipped_at->translatedFormat('d M Y H:i') }}</dd></div>
                    <div><dt class="text-slate-600">Armada / ekspedisi</dt><dd class="font-semibold">{{ $order->courier }}</dd></div>
                    <div><dt class="text-slate-600">No. surat jalan</dt><dd class="font-mono font-semibold">{{ $order->tracking_number }}</dd></div>
                    @if ($order->ready_at)<div class="sm:col-span-3"><dt class="text-slate-600">Siap dikirim</dt><dd>{{ $order->ready_at->translatedFormat('d M Y H:i') }} oleh {{ $order->readyBy?->name ?? 'Gudang' }}</dd></div>@endif
                </dl>
            </section>
        @endif

        @if ($order->pod_photo_path)
            <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="data-pod">
                <h2 id="data-pod" class="font-bold mb-4">Proof of Delivery</h2>
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-slate-600">Penerima</dt><dd class="font-semibold">{{ $order->pod_receiver_name }}</dd></div>
                    <div><dt class="text-slate-600">Tanggal diterima</dt><dd class="font-semibold">{{ $order->delivered_at?->translatedFormat('d M Y H:i') }}</dd></div>
                    @if ($order->pod_notes)<div class="sm:col-span-2"><dt class="text-slate-600">Catatan</dt><dd>{{ $order->pod_notes }}</dd></div>@endif
                </dl>
                @php($podUrl = route('backoffice.marketing.orders.file', [$order, 'bukti-terima']))
                @if ($order->fileIsPdf('bukti-terima'))
                    <a href="{{ $podUrl }}" target="_blank" rel="noopener" class="mt-4 inline-block font-semibold text-red-700 hover:underline">Buka dokumen penerimaan (PDF) ↗</a>
                @else
                    <a href="{{ $podUrl }}" target="_blank" rel="noopener" class="mt-4 block max-w-md overflow-hidden rounded-lg border border-slate-200">
                        <img src="{{ $podUrl }}" alt="Dokumen penerimaan {{ $order->order_number }}" class="w-full object-contain bg-slate-50 max-h-96" loading="lazy">
                    </a>
                @endif
            </section>
        @endif

        @include('backoffice.partials.order-history', ['histories' => $order->histories])
    </div>

    {{-- TINDAKAN sesuai status (Tabel 2, kolom Pelaksana) --}}
    <aside class="space-y-6">
        <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="aksi">
            <h2 id="aksi" class="font-bold mb-3">Tindakan</h2>

            @switch($status)
                @case(OrderStatus::MenungguKonfirmasi)
                    <p class="text-sm text-slate-700">Menunggu member mengonfirmasi pesanan di Member Portal. Detail masih bisa <a href="{{ route('backoffice.marketing.orders.edit', $order) }}" class="font-semibold text-red-700 hover:underline">diubah</a>.</p>
                    @break

                @case(OrderStatus::Terkonfirmasi)
                    <p class="text-sm text-slate-700 mb-4">Member sudah mengonfirmasi. Catat ketentuan pemenuhan dan terbitkan tagihan pembayaran.</p>
                    <form method="POST" action="{{ route('backoffice.marketing.orders.invoice', $order) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="fulfillment_terms" class="block text-sm font-semibold mb-1">Ketentuan pemenuhan <span class="text-red-700">*</span></label>
                            <textarea id="fulfillment_terms" name="fulfillment_terms" rows="3" maxlength="1000" required class="{{ $input }}" placeholder="Contoh: Produksi 10–14 hari kerja setelah pembayaran terkonfirmasi; dikirim dengan armada DML.">{{ old('fulfillment_terms') }}</textarea>
                        </div>
                        <div>
                            <label for="payment_due_date" class="block text-sm font-semibold mb-1">Batas pembayaran <span class="text-red-700">*</span></label>
                            <input id="payment_due_date" name="payment_due_date" type="date" min="{{ now()->toDateString() }}" required value="{{ old('payment_due_date', now()->addDays(config('dml.payment_due_days'))->toDateString()) }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="payment_terms" class="block text-sm font-semibold mb-1">Ketentuan pembayaran</label>
                            <textarea id="payment_terms" name="payment_terms" rows="2" maxlength="1000" class="{{ $input }}" placeholder="Contoh: Pembayaran penuh via transfer sebelum produksi.">{{ old('payment_terms') }}</textarea>
                        </div>
                        <p class="text-sm">Nominal tagihan: <strong>{{ Order::rupiah($order->total) }}</strong></p>
                        <button type="submit" class="{{ $btnPrimary }}">Terbitkan Tagihan</button>
                    </form>
                    @break

                @case(OrderStatus::MenungguPembayaran)
                    @if ($order->payment_status === PaymentStatus::MenungguVerifikasi)
                        <p class="text-sm text-slate-700 mb-4">Cocokkan bukti transfer dengan mutasi rekening sebesar <strong>{{ Order::rupiah($order->total) }}</strong>.</p>
                        <form method="POST" action="{{ route('backoffice.marketing.orders.payment.approve', $order) }}" onsubmit="return confirm('Pembayaran sudah masuk dan sesuai?');">
                            @csrf
                            <button type="submit" class="{{ $btnGreen }}">Konfirmasi Pembayaran</button>
                        </form>
                        <form method="POST" action="{{ route('backoffice.marketing.orders.payment.reject', $order) }}" class="mt-5 space-y-2 border-t border-slate-200 pt-4">
                            @csrf
                            <label for="payment_rejection_note" class="block text-sm font-semibold">Tolak bukti pembayaran</label>
                            <textarea id="payment_rejection_note" name="payment_rejection_note" rows="3" maxlength="1000" required class="{{ $input }}" placeholder="Contoh: nominal transfer kurang Rp 50.000 / foto tidak terbaca.">{{ old('payment_rejection_note') }}</textarea>
                            <button type="submit" class="w-full rounded-lg border border-red-300 text-red-800 hover:bg-red-50 font-semibold px-4 py-2 text-sm">Tolak &amp; Minta Unggah Ulang</button>
                        </form>
                    @else
                        <p class="text-sm text-slate-700">Menunggu member membayar dan mengunggah bukti sebelum <strong>{{ $order->payment_due_date?->translatedFormat('d M Y') }}</strong>@if ($order->isPaymentOverdue()) <span class="text-red-700 font-semibold">(sudah lewat)</span>@endif.</p>
                    @endif
                    @break

                @case(OrderStatus::PembayaranTerkonfirmasi)
                    <p class="text-sm text-slate-700 mb-4">Pembayaran terkonfirmasi dan Gudang sudah diberi notifikasi. Produksi / persiapan barang dapat dimulai oleh Marketing atau Gudang.</p>
                    <form method="POST" action="{{ route('backoffice.marketing.orders.production', $order) }}">
                        @csrf
                        <button type="submit" class="{{ $btnPrimary }}">Mulai Produksi / Persiapan</button>
                    </form>
                    @break

                @case(OrderStatus::DalamProduksi)
                    <p class="text-sm text-slate-700">Pesanan sedang diproduksi / disiapkan. <strong>Gudang</strong> akan menandai barang <strong>Siap Dikirim</strong>; Anda akan menerima notifikasi.</p>
                    @break

                @case(OrderStatus::SiapDikirim)
                    <p class="text-sm text-slate-700 mb-4">Gudang menandai barang siap. Catat data pengiriman.</p>
                    <form method="POST" action="{{ route('backoffice.marketing.orders.ship', $order) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="shipped_at" class="block text-sm font-semibold mb-1">Tanggal pengiriman <span class="text-red-700">*</span></label>
                            <input id="shipped_at" name="shipped_at" type="datetime-local" required value="{{ old('shipped_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="courier" class="block text-sm font-semibold mb-1">Armada / ekspedisi <span class="text-red-700">*</span></label>
                            <input id="courier" name="courier" value="{{ old('courier') }}" required maxlength="100" class="{{ $input }}" placeholder="Contoh: Armada DML / JNE Trucking">
                        </div>
                        <div>
                            <label for="tracking_number" class="block text-sm font-semibold mb-1">Nomor surat jalan <span class="text-red-700">*</span></label>
                            <input id="tracking_number" name="tracking_number" value="{{ old('tracking_number') }}" required maxlength="100" class="{{ $input }}">
                        </div>
                        <button type="submit" class="{{ $btnPrimary }}">Catat Pengiriman</button>
                    </form>
                    @break

                @case(OrderStatus::DalamPengiriman)
                    <p class="text-sm text-slate-700 mb-4">Setelah barang diterima customer, catat bukti penerimaan (Proof of Delivery).</p>
                    <form method="POST" action="{{ route('backoffice.marketing.orders.deliver', $order) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label for="delivered_at" class="block text-sm font-semibold mb-1">Tanggal penerimaan <span class="text-red-700">*</span></label>
                            <input id="delivered_at" name="delivered_at" type="datetime-local" required value="{{ old('delivered_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="pod_receiver_name" class="block text-sm font-semibold mb-1">Nama penerima <span class="text-red-700">*</span></label>
                            <input id="pod_receiver_name" name="pod_receiver_name" value="{{ old('pod_receiver_name') }}" required maxlength="150" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="pod_photo" class="block text-sm font-semibold mb-1">Dokumen pendukung <span class="text-red-700">*</span></label>
                            <input id="pod_photo" name="pod_photo" type="file" required accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-sm">
                            <p class="mt-1 text-xs text-slate-600">Foto / scan surat jalan bertanda tangan. JPG, PNG, WEBP, atau PDF, maks. 2 MB.</p>
                        </div>
                        <div>
                            <label for="pod_notes" class="block text-sm font-semibold mb-1">Catatan</label>
                            <textarea id="pod_notes" name="pod_notes" rows="2" maxlength="1000" class="{{ $input }}">{{ old('pod_notes') }}</textarea>
                        </div>
                        <button type="submit" class="{{ $btnGreen }}">Simpan Proof of Delivery</button>
                    </form>
                    @break

                @case(OrderStatus::Diterima)
                    <p class="text-sm text-slate-700 mb-4">Barang sudah diterima dan Proof of Delivery tercatat. Tutup pesanan agar tersimpan di riwayat.</p>
                    <form method="POST" action="{{ route('backoffice.marketing.orders.complete', $order) }}">
                        @csrf
                        <button type="submit" class="{{ $btnGreen }}">Tutup Pesanan (Selesai)</button>
                    </form>
                    @break

                @case(OrderStatus::Selesai)
                    <p class="text-sm text-emerald-800 font-semibold">Pesanan selesai {{ $order->completed_at?->translatedFormat('d M Y') }}.</p>
                    @break

                @case(OrderStatus::Dibatalkan)
                    <p class="text-sm text-red-800">Dibatalkan oleh {{ $order->cancelledBy?->name ?? 'Marketing' }}: {{ $order->cancel_reason }}</p>
                    @break
            @endswitch

            @if ($status->isCancellable())
                <details class="mt-5 border-t border-slate-200 pt-4" @if ($errors->has('cancel_reason')) open @endif>
                    <summary class="cursor-pointer text-sm font-semibold text-slate-600 hover:text-red-700">Batalkan pesanan</summary>
                    <form method="POST" action="{{ route('backoffice.marketing.orders.cancel', $order) }}" class="mt-3 space-y-2" onsubmit="return confirm('Batalkan pesanan {{ $order->order_number }}?');">
                        @csrf
                        <textarea name="cancel_reason" rows="2" maxlength="1000" required class="{{ $input }}" placeholder="Alasan pembatalan (mis. customer membatalkan via WhatsApp)">{{ old('cancel_reason') }}</textarea>
                        <button type="submit" class="w-full rounded-lg border border-red-300 text-red-800 hover:bg-red-50 font-semibold px-4 py-2 text-sm">Batalkan Pesanan</button>
                    </form>
                </details>
            @endif
        </section>
    </aside>
</div>
@endsection
