@extends('layouts.backoffice')
@section('title', $mode === 'edit' ? 'Ubah Pesanan '.$order->order_number : 'Konversi Inquiry '.$inquiry->inquiry_number)
@use('App\Enums\ShipmentMode')
@section('heading', $mode === 'edit' ? 'Ubah Detail Pesanan' : 'Konversi Inquiry menjadi Pesanan')

@php
    $editing = $mode === 'edit';
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-600';
    $oldItems = old('items', $rows);
    $verification = $inquiry?->latestVerification;
    $currency = (ShipmentMode::tryFrom((string) old('shipment_mode')) ?? $defaults['shipment_mode'])->currency();
@endphp

{{-- UC-17 Mengonversi Inquiry menjadi Pesanan (FR-19) · UC-18 Mengelola Data Pesanan (FR-20) --}}
@section('content')
<nav class="text-sm mb-4" aria-label="Breadcrumb">
    @if ($editing)
        <a href="{{ route('backoffice.marketing.orders.show', $order) }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke pesanan {{ $order->order_number }}</a>
    @else
        <a href="{{ route('backoffice.marketing.inquiries.show', $inquiry) }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke inquiry {{ $inquiry->inquiry_number }}</a>
    @endif
</nav>

<p class="mb-5 max-w-3xl text-sm text-slate-700">
    @if ($editing)
        Detail pesanan masih bisa diubah karena member belum mengonfirmasi. Member akan menerima notifikasi perubahan.
    @else
        Data produk diambil langsung dari inquiry <strong>{{ $inquiry->inquiry_number }}</strong> (tanpa input ulang). Lengkapi harga yang sudah disepakati
        dengan customer. Setelah disimpan, inquiry berstatus <strong>Dikonversi</strong> dan pesanan tampil di <strong>Member Portal</strong> dengan status
        <strong>Menunggu Konfirmasi</strong>.
    @endif
</p>

@if ($verification?->result)
    <p class="mb-5 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm">
        Hasil verifikasi Gudang: @include('backoffice.partials.status-badge', ['status' => $verification->result])
        <span class="text-slate-700">— tersedia {{ number_format($verification->available_quantity, 0, ',', '.') }} {{ $inquiry->unit }}@if ($est = $verification->estimateLabel()), estimasi penyediaan {{ $est }}@endif.</span>
    </p>
@endif

<form method="POST" action="{{ $editing ? route('backoffice.marketing.orders.update', $order) : route('backoffice.marketing.orders.store', $inquiry) }}" class="space-y-6" data-order-form>
    @csrf
    @if ($editing) @method('PUT') @endif

    <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="judul-member">
        <h2 id="judul-member" class="font-bold mb-4">Member Pemilik Pesanan</h2>
        @if ($editing)
            <p class="text-sm"><strong>{{ $order->member->name }}</strong>{{ $order->member->company ? ' · '.$order->member->company : '' }} ({{ $order->member->email }})</p>
        @else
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
                    Inquiry dikirim oleh member yang sedang login, jadi akunnya sudah terpilih.
                @elseif ($suggestedMember)
                    Dipilih otomatis karena email inquiry ({{ $inquiry->email }}) sama dengan email member.
                @else
                    Inquiry dikirim tanpa akun. Minta customer mendaftar di Member Portal, lalu pilih akunnya di sini.
                @endif
            </p>
        @endif
    </section>

    <section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="judul-produk">
        <h2 id="judul-produk" class="font-bold mb-4">Produk, Spesifikasi &amp; Harga</h2>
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
                        <label for="item-{{ $i }}-price" class="block text-sm font-semibold mb-1">Harga satuan (<span data-currency-symbol>{{ $currency->symbol() }}</span>) <span class="text-red-700">*</span></label>
                        <input id="item-{{ $i }}-price" name="items[{{ $i }}][unit_price]" type="number" min="{{ $currency->step() }}" step="{{ $currency->step() }}" value="{{ $row['unit_price'] ?? '' }}" required placeholder="Contoh: {{ $currency->toInput($currency->scale() === 1 ? 12500 : 185) }}" class="{{ $input }}" data-price>
                        <p class="mt-1 text-xs text-slate-600">Subtotal: <strong data-line-total>{{ $currency->format(0) }}</strong></p>
                    </div>
                </fieldset>
            @endforeach
        </div>
    </section>

    {{-- FR-19: pilihan indent --}}
    <section class="bg-white rounded-xl border {{ $requiresIndent ? 'border-amber-300' : 'border-slate-200' }} p-5" aria-labelledby="judul-indent">
        <h2 id="judul-indent" class="font-bold mb-2">Indent</h2>
        @if ($requiresIndent)
            <p class="mb-3 text-sm text-amber-900">Gudang menyatakan bahan <strong>Tidak Tersedia</strong>, sehingga pesanan hanya dapat dibuat sebagai indent.</p>
        @endif
        <label class="flex items-start gap-3 text-sm">
            <input type="hidden" name="is_indent" value="0">
            <input type="checkbox" name="is_indent" value="1" @checked(old('is_indent', $defaults['is_indent'])) class="mt-0.5 h-4 w-4 accent-red-700" data-indent-toggle>
            <span>Pesanan <strong>indent</strong> — bahan belum (seluruhnya) tersedia; produksi dimulai setelah bahan datang.</span>
        </label>
        <div class="mt-3 max-w-md" data-indent-field>
            <label for="indent_estimate" class="block text-sm font-semibold mb-1">Estimasi ketersediaan bahan</label>
            <input id="indent_estimate" name="indent_estimate" value="{{ old('indent_estimate', $defaults['indent_estimate']) }}" maxlength="150" class="{{ $input }}" placeholder="Contoh: 2–3 minggu / 15 Jan 2027">
        </div>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 p-5 grid gap-4 sm:grid-cols-2" aria-labelledby="judul-kirim">
        <h2 id="judul-kirim" class="font-bold sm:col-span-2">Pengiriman &amp; Ketentuan yang Disepakati</h2>
        <div>
            <label for="shipment_mode" class="block text-sm font-semibold mb-1">Jalur kirim <span class="text-red-700">*</span></label>
            <select id="shipment_mode" name="shipment_mode" required class="{{ $input }}" data-shipment-mode>
                @foreach (ShipmentMode::choices($order?->shipment_mode) as $shipmentMode)
                    <option value="{{ $shipmentMode->value }}" data-export="{{ $shipmentMode->isExport() ? '1' : '0' }}" data-currency="{{ $shipmentMode->currency()->value }}" data-term="{{ $shipmentMode->tradeTerm() }}" @selected(old('shipment_mode', $defaults['shipment_mode']->value) === $shipmentMode->value)>{{ $shipmentMode->description() }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-600">Semua pesanan dikirim ke luar negeri dan ditagih dalam USD.</p>
            <p class="mt-1 text-xs font-semibold text-amber-900" role="status" data-currency-notice hidden></p>
        </div>
        <div data-trade-term hidden>
            <p class="mb-1 text-sm font-semibold">Syarat pengiriman</p>
            <p class="py-2 text-sm font-bold" data-trade-term-name></p>
            <p class="text-xs text-slate-600">Harga satuan mencakup biaya sampai titik ini. Ongkir internasional dan asuransi ditanggung pembeli, jadi tidak ditagihkan.</p>
        </div>
        <div data-shipping-field>
            <label for="shipping_cost" class="block text-sm font-semibold mb-1">Ongkos kirim (<span data-currency-symbol>{{ $currency->symbol() }}</span>)</label>
            <input id="shipping_cost" name="shipping_cost" type="number" min="0" step="{{ $currency->step() }}" value="{{ old('shipping_cost', $defaults['shipping_cost'] ?? 0) }}" class="{{ $input }}" data-shipping>
        </div>
        <div class="sm:col-span-2">
            <label for="shipping_address" class="block text-sm font-semibold mb-1">Alamat pengiriman <span class="font-normal text-slate-600">(kosongkan bila member yang mengisi)</span></label>
            <textarea id="shipping_address" name="shipping_address" rows="2" maxlength="500" class="{{ $input }}" placeholder="Nama jalan dan nomor gudang / pabrik customer">{{ old('shipping_address', $defaults['shipping_address']) }}</textarea>
            <p class="mt-1 text-xs text-slate-600">Member memeriksa alamat ini, dan bisa memperbaikinya, sebelum mengonfirmasi pesanan.</p>
        </div>
        <fieldset class="grid gap-4 sm:col-span-2 sm:grid-cols-2" data-export-fields>
            <legend class="sr-only">Tujuan luar negeri</legend>
            @include('partials.export-address-fields', ['values' => collect($defaults)->toArray(), 'inputClass' => $input, 'labelClass' => 'block text-sm font-semibold mb-1', 'complete' => false, 'portLabel' => 'Pelabuhan / bandara tujuan'])
        </fieldset>
        <div class="sm:col-span-2">
            <label for="terms" class="block text-sm font-semibold mb-1">Ketentuan yang disepakati <span class="font-normal text-slate-600">(opsional)</span></label>
            <textarea id="terms" name="terms" rows="3" maxlength="2000" class="{{ $input }}" placeholder="Contoh: Size tolerance ±0.5 mm. Goods are packed on export pallets.">{{ old('terms', $defaults['terms']) }}</textarea>
            <p class="mt-1 text-xs text-slate-600">Ketentuan pemenuhan dan tagihan pembayaran dicatat setelah member mengonfirmasi pesanan. Tulis dalam bahasa Inggris karena teks ini tampil ke pembeli apa adanya.</p>
        </div>
    </section>

    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-lg">Total pesanan: <strong class="text-2xl font-extrabold" data-grand-total>{{ $currency->format(0) }}</strong></p>
        <button type="submit" class="rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold px-5 py-2.5 text-sm">
            {{ $editing ? 'Simpan Perubahan' : 'Konversi menjadi Pesanan' }}
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.querySelector('[data-order-form]');
    var mode = form.querySelector('[data-shipment-mode]');
    var currency = mode.selectedOptions[0].dataset.currency;
    var shipping = form.querySelector('[data-shipping]');
    // Dihitung dalam satuan terkecil (rupiah / sen), sama seperti di server.
    var minor = function (value) { return Math.round((parseFloat(value) || 0) * (currency === 'USD' ? 100 : 1)); };
    var fmt = function (n) {
        return currency === 'USD'
            ? 'USD ' + (n / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
            : 'Rp ' + n.toLocaleString('id-ID');
    };
    function recalc() {
        var total = 0;
        form.querySelectorAll('[data-order-row]').forEach(function (row) {
            var line = (+row.querySelector('[data-qty]').value || 0) * minor(row.querySelector('[data-price]').value);
            row.querySelector('[data-line-total]').textContent = fmt(line);
            total += line;
        });
        if (!shipping.disabled) total += minor(shipping.value);
        form.querySelector('[data-grand-total]').textContent = fmt(total);
    }
    var toggle = form.querySelector('[data-indent-toggle]');
    function indent() { form.querySelector('[data-indent-field]').hidden = !toggle.checked; }
    toggle.addEventListener('change', indent);
    form.addEventListener('input', recalc);
    var exportFields = form.querySelector('[data-export-fields]');
    function destination() {
        var isExport = mode.selectedOptions[0].dataset.export === '1';
        exportFields.hidden = exportFields.disabled = !isExport;
        exportFields.querySelector('[data-export-required]').required = isExport;
        // FOB/FCA: ongkir tidak ditagihkan, jadi kolomnya diganti keterangan syarat pengiriman.
        form.querySelector('[data-shipping-field]').hidden = shipping.disabled = isExport;
        form.querySelector('[data-trade-term]').hidden = !isExport;
        form.querySelector('[data-trade-term-name]').textContent = mode.selectedOptions[0].dataset.term;
    }
    // Angka rupiah tidak boleh terbawa menjadi dolar (atau sebaliknya), jadi harga dikosongkan saat mata uang berganti.
    function switchCurrency() {
        var next = mode.selectedOptions[0].dataset.currency;
        if (next === currency) return;
        currency = next;
        var usd = currency === 'USD', step = usd ? '0.01' : '1';
        form.querySelectorAll('[data-currency-symbol]').forEach(function (el) { el.textContent = usd ? 'USD' : 'Rp'; });
        form.querySelectorAll('[data-price]').forEach(function (input) {
            input.value = '';
            input.min = input.step = step;
            input.placeholder = usd ? 'Contoh: 1.85' : 'Contoh: 12500';
        });
        shipping.value = 0;
        shipping.step = step;
        var notice = form.querySelector('[data-currency-notice]');
        notice.hidden = false;
        notice.textContent = 'Mata uang berganti ke ' + (usd ? 'USD. Isi ulang harga satuan.' : 'rupiah. Isi ulang harga satuan dan ongkos kirim.');
        recalc();
    }
    mode.addEventListener('change', function () { destination(); switchCurrency(); });
    indent(); destination(); recalc();
})();
</script>
@endpush
