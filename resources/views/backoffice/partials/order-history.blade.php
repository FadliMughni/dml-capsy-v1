{{-- FR-32 — riwayat perubahan status: waktu, pengguna, status sebelum → sesudah, catatan. --}}
<section class="bg-white rounded-xl border border-slate-200 p-5" aria-labelledby="riwayat-status">
    <h2 id="riwayat-status" class="font-bold mb-4">{{ $title ?? 'Riwayat Perubahan Status' }}</h2>
    <ol class="space-y-4">
        @forelse ($histories->reverse() as $history)
            @php($from = $history->from_status)
            @php($to = $history->to_status ?? $history->status)
            <li class="border-l-4 {{ $loop->first ? 'border-red-600' : 'border-slate-300' }} pl-4">
                <p class="text-xs text-slate-600">
                    <time datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->translatedFormat('d M Y H:i') }}</time>
                    · {{ $history->user?->name ?? 'Sistem / Customer' }}
                </p>
                <p class="mt-1 flex flex-wrap items-center gap-1.5 text-sm">
                    @if ($from && $from !== $to)
                        @include('backoffice.partials.status-badge', ['status' => $from])
                        <span aria-label="menjadi">→</span>
                    @endif
                    @include('backoffice.partials.status-badge', ['status' => $to])
                </p>
                @if ($history->note)<p class="text-sm mt-1 text-slate-800">{{ $history->note }}</p>@endif
            </li>
        @empty
            <li class="text-sm text-slate-700">Belum ada riwayat status.</li>
        @endforelse
    </ol>
</section>
