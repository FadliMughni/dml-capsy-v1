@extends('layouts.app')

@section('title', __('Member Portal').' - PT Duta Mitra Luhur')
@section('meta_description', 'Masuk ke Member Portal Duta Rubber untuk mengonfirmasi pesanan, mengunggah bukti pembayaran, dan memantau status pengiriman.')

{{-- UC-07 — Login Member (halaman utama Member Portal) --}}
@section('content')
<section class="section">
    <div class="container-page grid max-w-5xl items-start gap-10 lg:grid-cols-2">
        <div>
            <p class="eyebrow">{{ __('Member Portal') }}</p>
            <h1 class="section-title">Pantau pesanan Anda dalam satu tempat</h1>
            <p class="section-lead">Masuk untuk mengonfirmasi penawaran harga, melihat informasi pembayaran, mengunggah bukti transfer, dan memantau pesanan hingga sampai di lokasi Anda.</p>

            <ol class="mt-8 space-y-4 text-sm">
                @foreach ([
                    ['Konfirmasi pesanan', 'Setujui penawaran harga dari Tim Marketing.'],
                    ['Bayar & unggah bukti', 'Lihat rekening tujuan dan unggah bukti transfer.'],
                    ['Pantau status', 'Diproses, dikirim, hingga diterima — lengkap dengan linimasa.'],
                    ['Proof of Delivery & riwayat', 'Lihat bukti penerimaan barang dan semua pesanan lama.'],
                ] as [$step, $desc])
                    <li class="flex gap-4">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-600 text-sm font-black text-onaccent" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span><strong class="block text-white">{{ $step }}</strong><span class="text-slate-400">{{ $desc }}</span></span>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
            @include('member.partials.flash')

            @auth
                @unless (auth()->user()->isMember())
                    <div class="mb-6 rounded-xl border border-amber-400/40 bg-amber-400/10 px-4 py-3 text-sm text-amber-300" role="status">
                        Anda sedang masuk sebagai staf (<strong>{{ auth()->user()->email }}</strong>). Masuk dengan akun member di bawah, atau
                        <a href="{{ route('backoffice.home') }}" class="font-bold underline">kembali ke backoffice</a>.
                    </div>
                @endunless
            @endauth

            <h2 class="text-xl font-extrabold text-white">Masuk Member</h2>
            <p class="mt-1 text-sm text-slate-400">Belum punya akun? <a href="{{ route('member.register') }}" class="font-bold text-red-400 hover:underline">Daftar gratis</a></p>

            <form method="POST" action="{{ route('member.login') }}" class="mt-6 space-y-4" novalidate>
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p id="email-error" class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="field"
                           @error('password') aria-invalid="true" @enderror>
                    @error('password') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-600 accent-red-600"> Ingat saya
                </label>
                <button type="submit" class="btn btn-primary w-full">Masuk</button>
            </form>

            <p class="mt-6 rounded-lg border border-slate-800 px-3 py-2 text-xs text-slate-400">
                Akun demo: <span class="font-mono text-slate-200">member@dml.test</span> / <span class="font-mono text-slate-200">password</span>
            </p>
        </div>
    </div>
</section>
@endsection
