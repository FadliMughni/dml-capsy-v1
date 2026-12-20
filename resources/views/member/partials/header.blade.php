{{-- Kepala area member: sapaan, menu (Pesanan Aktif / Riwayat / Pesan Produk), tombol keluar. --}}
@php
    $member = auth()->user();
    $tabs = [
        ['route' => 'member.orders.index', 'active' => ['member.orders.index', 'member.orders.show'], 'label' => 'Pesanan Aktif'],
        ['route' => 'member.orders.history', 'active' => ['member.orders.history'], 'label' => 'Riwayat Pesanan'],
        ['route' => 'member.notifications', 'active' => ['member.notifications'], 'label' => 'Notifikasi'],
    ];
    $unread = $member->unreadNotifications()->count();
@endphp
<section class="border-b border-slate-800">
    <div class="container-page py-8 sm:py-10">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Member Portal</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-400">
                    Masuk sebagai <strong class="text-slate-200">{{ $member->name }}</strong>@if ($member->company) · {{ $member->company }}@endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('catalog.index') }}" class="btn btn-secondary btn-sm">+ Pesan Produk Lagi</a>
                <form method="POST" action="{{ route('member.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm text-slate-300 hover:bg-slate-800 hover:text-white">Keluar</button>
                </form>
            </div>
        </div>

        <nav class="mt-6 flex gap-1 overflow-x-auto" aria-label="Menu member">
            @foreach ($tabs as $tab)
                @php($isActive = request()->routeIs(...$tab['active']))
                <a href="{{ route($tab['route']) }}" @if ($isActive) aria-current="page" @endif
                   class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-bold transition-colors {{ $isActive ? 'bg-red-600 text-onaccent' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    {{ $tab['label'] }}
                    @if ($tab['route'] === 'member.notifications' && $unread)
                        <span class="ml-1 rounded-full bg-amber-400 px-1.5 text-xs font-black text-slate-900" aria-label="{{ $unread }} belum dibaca">{{ $unread }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>
</section>
