{{-- Tag material produk; tiap tag menautkan ke katalog yang difilter material tersebut. --}}
@props(['product'])

@php($keys = $product->materialKeys())

<ul {{ $attributes->class(['flex flex-wrap gap-1.5']) }} aria-label="{{ __('Material') }}">
    @forelse ($keys as $key)
        <li>
            <a href="{{ route('catalog.index', ['material' => [$key]]) }}#produk"
               class="inline-flex items-center rounded-md border border-red-500/40 bg-red-950/50 px-2 py-0.5 text-[11px] font-bold text-red-200 hover:border-red-400 hover:text-white">
                {{ \App\Support\MaterialGuide::filterLabel($key) }}
            </a>
        </li>
    @empty
        <li>
            <a href="{{ route('catalog.index', ['material' => [\App\Support\MaterialGuide::CUSTOM_KEY]]) }}#produk"
               class="inline-flex items-center rounded-md border border-slate-600 bg-slate-800 px-2 py-0.5 text-[11px] font-bold text-slate-200 hover:border-slate-400"
               title="{{ $product->material }}">
                {{ __('Kompon Khusus') }}
            </a>
        </li>
    @endforelse
</ul>
