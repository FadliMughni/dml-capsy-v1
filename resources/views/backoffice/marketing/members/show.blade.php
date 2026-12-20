@extends('layouts.backoffice')
@section('title', 'Member '.$member->name)
@section('heading', 'Detail Member')

@use('App\Models\Order')

@section('content')
<nav class="text-sm mb-4" aria-label="Breadcrumb">
    <a href="{{ route('backoffice.marketing.members.index') }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke data member</a>
</nav>

<div class="grid gap-6 lg:grid-cols-3">
    <section class="bg-white rounded-xl border border-slate-200 p-5 lg:col-span-1 h-fit" aria-labelledby="profil">
        <div class="flex items-start justify-between gap-3">
            <h2 id="profil" class="font-bold">{{ $member->name }}</h2>
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $member->is_active ? 'bg-emerald-100 text-emerald-900 ring-emerald-300' : 'bg-slate-200 text-slate-800 ring-slate-400' }}">{{ $member->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <dl class="mt-4 space-y-3 text-sm">
            <div><dt class="text-slate-600">Perusahaan</dt><dd class="font-semibold">{{ $member->company ?: '—' }}</dd></div>
            <div><dt class="text-slate-600">Email</dt><dd class="font-semibold break-all">{{ $member->email }}</dd></div>
            <div><dt class="text-slate-600">WhatsApp</dt><dd class="font-semibold">{{ $member->phone ?: '—' }}</dd></div>
            <div><dt class="text-slate-600">Terdaftar</dt><dd class="font-semibold">{{ $member->created_at->translatedFormat('d F Y') }}</dd></div>
        </dl>
        <div class="mt-5 flex flex-col gap-2">
            <a href="{{ route('backoffice.marketing.members.edit', $member) }}" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold px-4 py-2 text-sm text-center">Ubah Data</a>
            <form method="POST" action="{{ route('backoffice.marketing.members.toggle', $member) }}"
                  onsubmit="return confirm('{{ $member->is_active ? 'Nonaktifkan akun ini? Member tidak akan bisa login.' : 'Aktifkan kembali akun ini?' }}');">
                @csrf @method('PATCH')
                <button type="submit" class="w-full rounded-lg border px-4 py-2 text-sm font-semibold {{ $member->is_active ? 'border-red-300 text-red-800 hover:bg-red-50' : 'border-emerald-300 text-emerald-800 hover:bg-emerald-50' }}">
                    {{ $member->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </button>
            </form>
        </div>
    </section>

    <div class="lg:col-span-2 space-y-6">
        <section class="bg-white rounded-xl border border-slate-200 overflow-hidden" aria-labelledby="pesanan">
            <h2 id="pesanan" class="font-bold px-5 pt-5 pb-3">Riwayat Pesanan ({{ $member->orders->count() }})</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($member->orders as $order)
                    <li class="px-5 py-3 flex flex-col sm:flex-row sm:items-center gap-2">
                        <a href="{{ route('backoffice.marketing.orders.show', $order) }}" class="font-mono font-semibold text-red-700 hover:underline">{{ $order->order_number }}</a>
                        <span class="text-slate-700 sm:flex-1">{{ $order->itemsSummary() }}</span>
                        <span class="font-semibold whitespace-nowrap">{{ Order::rupiah($order->total) }}</span>
                        @include('backoffice.partials.status-badge', ['status' => $order->status])
                    </li>
                @empty
                    <li class="px-5 py-4 text-slate-600">Belum ada pesanan.</li>
                @endforelse
            </ul>
        </section>

        <section class="bg-white rounded-xl border border-slate-200 overflow-hidden" aria-labelledby="inquiry">
            <h2 id="inquiry" class="font-bold px-5 pt-5 pb-3">Inquiry yang Dikirim</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($member->inquiries as $inquiry)
                    <li class="px-5 py-3 flex flex-col sm:flex-row sm:items-center gap-2">
                        <a href="{{ route('backoffice.marketing.inquiries.show', $inquiry) }}" class="font-mono font-semibold text-red-700 hover:underline">{{ $inquiry->inquiry_number }}</a>
                        <span class="text-slate-700 sm:flex-1">{{ $inquiry->product_name }}</span>
                        @include('backoffice.partials.status-badge', ['status' => $inquiry->status])
                    </li>
                @empty
                    <li class="px-5 py-4 text-slate-600">Belum ada inquiry yang dikirim saat login.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
