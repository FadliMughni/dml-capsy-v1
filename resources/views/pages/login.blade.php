@extends('layouts.app')

@section('title', __('Login').' - PT Duta Mitra Luhur')
@section('meta_description', __('Login ke akun Duta Rubber untuk mengonfirmasi pesanan, mengunggah bukti pembayaran, dan memantau status pengiriman.'))

{{-- UC-07 & PBI 14 — satu halaman Login untuk member dan staf --}}
@section('content')
<section class="section">
    <div class="container-page max-w-md">
        <h1 class="section-title text-center">{{ __('Login') }}</h1>
        <p class="mt-2 mb-8 text-center text-slate-400">{{ __('Masuk dengan email dan password akun Anda.') }}</p>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
            @include('member.partials.flash')

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
                @csrf
                <div>
                    <label for="email" class="label">{{ __('Email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p id="email-error" class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="label">{{ __('Password') }}</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="field"
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password') <p id="password-error" class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-600 accent-red-600"> {{ __('Ingat saya') }}
                </label>
                <button type="submit" class="btn btn-primary w-full">{{ __('Login') }}</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">{{ __('Belum punya akun member?') }} <a href="{{ route('member.register') }}" class="font-bold text-red-400 hover:underline">{{ __('Daftar gratis') }}</a></p>
        </div>

        <p class="mt-4 text-center text-xs text-slate-400">
            {{ __('Akun demo:') }} <span class="font-mono text-slate-200">member@dml.test</span> / <span class="font-mono text-slate-200">password</span>
        </p>
    </div>
</section>
@endsection
