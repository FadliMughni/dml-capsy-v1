@extends('layouts.backoffice')
@section('title', 'Buat Pesanan · '.$inquiry->inquiry_number)
@section('heading', 'Buat Pesanan dari Inquiry')

@php
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-600';
    $oldItems = old('items', $rows);
@endphp

@section('content')
<nav class="text-sm mb-4" aria-label="Breadcrumb">
    <a href="{{ route('backoffice.marketing.inquiries.show', $inquiry) }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke inquiry {{ $inquiry->inquiry_number }}</a>
</nav>

<p class="mb-5 max-w-3xl text-sm text-slate-700">
    Isi harga penawaran untuk setiap produk. Setelah disimpan, pesanan langsung muncul di <strong>Member Portal</strong> milik member yang dipilih
    dengan status <strong>Menunggu Konfirmasi</strong>. Member lalu mengonfirmasi, membayar, dan mengunggah bukti pembayaran.
</p>

@if ($inquiry->latestVerification?->result)
    <p class="mb-5 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm">
        Hasil cek Gudang: @include('backoffice.partials.status-badge', ['status' => $inquiry->latestVerification->result])
        <span class="text-slate-700">— tersedia {{ number_format($inquiry->latestVerification->available_quantity, 0, ',', '.') }} {{ $inquiry->unit }}@if ($est = $inquiry->latestVerification->estimateLabel()), estimasi {{ $est }}@endif.</span>
    </p>
@endif

<form method="POST" action="{{ route('backoffice.marketing.orders.store', $inquiry) }}" class="space-y-6" data-order-form>
    @csrf

    <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="judul-member">
        <h2 id="judul-member" class="font-bold mb-4">Member Pemilik Pesanan</h2>
        <label for="member_id" class="block text-sm font-semibold mb-1">Akun member <span class="text-red-700">*</span></label>
        <select id="member_id" name="member_id" required class="{{ $input }} max-w-lg">
            <option value="">— Pilih member —</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) old('member_id', $suggestedMember) === $member->id)>
                    {{ $member->name }}{{ $member->company ? ' · '.$member->company : '' }} ({{ $member->email }})
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-600">
            @if ($inquiry->user_id)
                LOI ini dikirim oleh member yang sedang login, jadi akunnya sudah terpilih.
            @elseif ($suggestedMember)
                Dipilih otomatis karena email LOI ({{ $inquiry->email }}) sama dengan email member.
            @else
                LOI dikirim tanpa akun. Minta customer mendaftar di Member Portal, lalu pilih akunnya di sini.
            @endif
        </p>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="judul-produk">
        <h2 id="judul-produk" class="font-bold mb-4">Produk &amp; Harga Penawaran</h2>
        <div class="space-y-4">
            @foreach ($oldItems as $i => $row)
                <fieldset class="rounded-lg border border-slate-200 p-4 grid gap-3 sm:grid-cols-6" data-order-row>
                    <legend class="px-1 text-xs font-semibold text-slate-600">Produk {{ $i + 1 }}</legend>
                    <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $row['product_id'] ?? '' }}">
                    <div class="sm:col-span-6">
                        <label for="item-{{ $i }}-name" class="block text-sm font-semibold mb-1">Nama produk</label>
                        <input id="item-{{ $i }}-name" name="items[{{ $i }}][product_name]" value="{{ $row['product_name'] }}" required maxlength="200" class="{{ $input }}">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="item-{{ $i }}-size" class="block text-sm font-semibold mb-1">Ukuran</label>
                        <input id="item-{{ $i }}-size" name="items[{{ $i }}][size]" value="{{ $row['size'] ?? '' }}" maxlength="150" class="{{ $input }}">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="item-{{ $i }}-variant" class="block text-sm font-semibold mb-1">Warna / varian</label>
                        <input id="item-{{ $i }}-variant" name="items[{{ $i }}][variant]" value="{{ $row['variant'] ?? '' }}" maxlength="150" class="{{ $input }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="item-{{ $i }}-qty" class="block text-sm font-semibold mb-1">Jumlah</label>
                        <input id="item-{{ $i }}-qty" name="items[{{ $i }}][quantity]" type="number" min="1" value="{{ $row['quantity'] }}" required class="{{ $input }}" data-qty>
                    </div>
                    <div class="sm:col-span-1">
                        <label for="item-{{ $i }}-unit" class="block text-sm font-semibold mb-1">Satuan</label>
                        <select id="item-{{ $i }}-unit" name="items[{{ $i }}][unit]" class="{{ $input }}">
                            @foreach ($units as $unit)
                                <option value="{{ $unit }}" @selected(($row['unit'] ?? 'Pcs') === $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="item-{{ $i }}-price" class="block text-sm font-semibold mb-1">Harga satuan (Rp) <span class="text-red-700">*</span></label>
                        <input id="item-{{ $i }}-price" name="items[{{ $i }}][unit_price]" type="number" min="1" step="1" value="{{ $row['unit_price'] ?? '' }}" required placeholder="Contoh: 12500" class="{{ $input }}" data-price>
                        <p class="mt-1 text-xs text-slate-600">Subtotal: <strong data-line-total>Rp 0</strong></p>
                    </div>
                </fieldset>
            @endforeach
        </div>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 p-5 grid gap-4 sm:grid-cols-2" aria-labelledby="judul-kirim">
        <h2 id="judul-kirim" class="font-bold sm:col-span-2">Pengiriman &amp; Pembayaran</h2>
        <div>
            <label for="shipping_cost" class="block text-sm font-semibold mb-1">Ongkos kirim (Rp)</label>
            <input id="shipping_cost" name="shipping_cost" type="number" min="0" step="1" value="{{ old('shipping_cost', 0) }}" class="{{ $input }}" data-shipping>
        </div>
        <div>
            <label for="payment_due_date" class="block text-sm font-semibold mb-1">Batas pembayaran <span class="text-red-700">*</span></label>
            <input id="payment_due_date" name="payment_due_date" type="date" min="{{ now()->toDateString() }}" required
                   value="{{ old('payment_due_date', now()->addDays(config('dml.payment_due_days'))->toDateString()) }}" class="{{ $input }}">
        </div>
        <div class="sm:col-span-2">
            <label for="shipping_address" class="block text-sm font-semibold mb-1">Alamat pengiriman <span class="text-red-700">*</span></label>
            <textarea id="shipping_address" name="shipping_address" rows="2" maxlength="500" required class="{{ $input }}" placeholder="Alamat lengkap gudang / pabrik customer">{{ old('shipping_address') }}</textarea>
        </div>
        <div class="sm:col-span-2">
            <label for="terms" class="block text-sm font-semibold mb-1">Ketentuan / catatan untuk member <span class="font-normal text-slate-600">(opsional)</span></label>
            <textarea id="terms" name="terms" rows="3" maxlength="2000" class="{{ $input }}" placeholder="Contoh: Harga belum termasuk PPN. Lead time produksi 14 hari kerja setelah pembayaran diverifikasi.">{{ old('terms') }}</textarea>
        </div>
    </section>

    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-lg">Total penawaran: <strong class="text-2xl font-extrabold" data-grand-total>Rp 0</strong></p>
        <button type="submit" class="rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold px-5 py-2.5 text-sm">Simpan &amp; Kirim ke Member Portal</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.querySelector('[data-order-form]');
    var fmt = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    function recalc() {
        var total = 0;
        form.querySelectorAll('[data-order-row]').forEach(function (row) {
            var line = (+row.querySelector('[data-qty]').value || 0) * (+row.querySelector('[data-price]').value || 0);
            row.querySelector('[data-line-total]').textContent = fmt(line);
            total += line;
        });
        total += +form.querySelector('[data-shipping]').value || 0;
        form.querySelector('[data-grand-total]').textContent = fmt(total);
    }
    form.addEventListener('input', recalc);
    recalc();
})();
</script>
@endpush
