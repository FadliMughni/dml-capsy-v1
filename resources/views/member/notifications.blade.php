@extends('layouts.app')

@section('title', __('Notifikasi').' · '.__('Member Portal').' - PT Duta Mitra Luhur')

@use('App\Support\MemberText')

{{-- FR-31 — notifikasi perubahan status pesanan untuk member --}}
@section('content')
@include('member.partials.header', ['title' => __('Notifikasi')])

<section class="section pt-8 sm:pt-10">
    <div class="container-page max-w-3xl">
        @include('member.partials.flash')

        @if ($notifications->total())
            <form method="POST" action="{{ route('member.notifications.read-all') }}" class="mb-4 text-right">
                @csrf
                <button type="submit" class="btn-link">{{ __('Tandai semua sudah dibaca') }}</button>
            </form>
        @endif

        <ul class="divide-y divide-slate-800 rounded-2xl border border-slate-800">
            @forelse ($notifications as $notification)
                <li>
                    <form method="POST" action="{{ route('member.notifications.read', $notification->id) }}">
                        @csrf
                        <button type="submit" class="flex w-full items-start gap-3 px-5 py-4 text-left hover:bg-slate-900/60">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->read_at ? 'bg-slate-700' : 'bg-red-500' }}" aria-hidden="true"></span>
                            <span class="flex-1">
                                <span class="block text-sm font-bold {{ $notification->read_at ? 'text-slate-300' : 'text-white' }}">{{ MemberText::localize($notification->data['title'] ?? 'Notifikasi') }}
                                    @unless ($notification->read_at)<span class="sr-only">{{ __('(belum dibaca)') }}</span>@endunless</span>
                                <span class="mt-0.5 block text-sm text-slate-400">{{ MemberText::localize($notification->data['message'] ?? '') }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $notification->created_at->translatedFormat('d M Y H:i') }} · {{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </button>
                    </form>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-400">{{ __('Belum ada notifikasi. Anda akan diberi tahu setiap kali status pesanan berubah.') }}</li>
            @endforelse
        </ul>

        <div class="mt-6">{{ $notifications->links() }}</div>
    </div>
</section>
@endsection
