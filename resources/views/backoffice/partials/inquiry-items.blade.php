{{-- Rincian produk Letter of Interest (multi-produk). $inquiry->items harus sudah dimuat. --}}
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-600">
            <tr>
                <th scope="col" class="py-2 pr-3">#</th>
                <th scope="col" class="py-2 pr-3">Produk</th>
                <th scope="col" class="py-2 pr-3 text-right">Jumlah</th>
                <th scope="col" class="py-2 pr-3">Ukuran</th>
                <th scope="col" class="py-2 pr-3">Warna / Varian</th>
                <th scope="col" class="py-2">Catatan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 align-top">
            @foreach ($inquiry->items as $item)
                <tr>
                    <td class="py-2.5 pr-3 text-slate-600">{{ $loop->iteration }}</td>
                    <td class="py-2.5 pr-3 font-semibold">
                        {{ $item->product_name }}
                        @if ($item->is_custom)
                            <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-bold text-amber-900">Custom</span>
                        @elseif ($item->product?->material)
                            <span class="block text-xs font-normal text-slate-600">{{ $item->product->material }}</span>
                        @endif
                    </td>
                    <td class="py-2.5 pr-3 text-right whitespace-nowrap font-semibold">{{ $item->quantityLabel() }}</td>
                    <td class="py-2.5 pr-3">{{ $item->size ?: '—' }}</td>
                    <td class="py-2.5 pr-3">{{ $item->variant ?: '—' }}</td>
                    <td class="py-2.5 whitespace-pre-line">{{ $item->notes ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
