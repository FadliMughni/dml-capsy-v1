@extends('layouts.backoffice')
@section('title', 'Data Member')
@section('heading', 'Data Member')
@use('App\Enums\Currency')

{{-- UC-23 Mengelola Data Member (FR-25) --}}
@section('content')
<form method="GET" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto] items-end" role="search">
    <div>
        <label for="q" class="block text-sm font-semibold mb-1">Cari</label>
        <input id="q" name="q" type="search" value="{{ $keyword }}" placeholder="Nama, perusahaan, email, WhatsApp…"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-600">
    </div>
    <div>
        <label for="akun" class="block text-sm font-semibold mb-1">Status akun</label>
        <select id="akun" name="akun" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Semua</option>
            <option value="aktif" @selected($state === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected($state === 'nonaktif')>Nonaktif</option>
        </select>
    </div>
    <button type="submit" class="rounded-lg bg-red-700 hover:bg-red-800 text-white font-semibold px-4 py-2 text-sm">Terapkan</button>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-5 py-3 border-b border-slate-200 text-sm text-slate-700">{{ $members->total() }} member terdaftar</div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Kontak</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Inquiry</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Pesanan</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Nilai Pesanan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Akun</th>
                    <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($members as $member)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><span class="block font-semibold">{{ $member->name }}</span><span class="block text-xs text-slate-600">{{ $member->company ?: '—' }}</span></td>
                        <td class="px-4 py-3"><span class="block break-all">{{ $member->email }}</span><span class="block text-xs text-slate-600">{{ $member->phone ?: '—' }}</span></td>
                        <td class="px-4 py-3 text-right">{{ $member->inquiries_count }}</td>
                        <td class="px-4 py-3 text-right">{{ $member->orders_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">@if ($member->orders_total_idr)<span class="block">{{ Currency::Rupiah->format($member->orders_total_idr) }}</span>@endif @if ($member->orders_total_usd || ! $member->orders_total_idr)<span class="block">{{ Currency::Dolar->format($member->orders_total_usd) }}</span>@endif</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $member->is_active ? 'bg-emerald-100 text-emerald-900 ring-emerald-300' : 'bg-slate-200 text-slate-800 ring-slate-400' }}">{{ $member->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('backoffice.marketing.members.show', $member) }}" class="font-semibold text-red-700 hover:underline">Detail<span class="sr-only"> {{ $member->name }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-600">Tidak ada member yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $members->links() }}</div>
@endsection
