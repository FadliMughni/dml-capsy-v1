@extends('layouts.app')

@section('title', __('Daftar Akun Member').' - PT Duta Mitra Luhur')

{{-- UC-07 — Registrasi Member --}}
@section('content')
<section class="section">
    <div class="container-page max-w-xl">
        <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('login') }}" class="hover:text-white">{{ __('Login') }}</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <span class="text-slate-200" aria-current="page">{{ __('Daftar') }}</span>
        </nav>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ __('Daftar Akun Member') }}</h1>
        <p class="section-lead">{{ __('Dengan akun member, permintaan (LOI) yang Anda kirim tersimpan otomatis dan pesanan bisa dikonfirmasi, dibayar, dan dipantau dari sini.') }}</p>

        <form method="POST" action="{{ route('member.register.store') }}" class="mt-8 space-y-5 rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8" novalidate>
            @csrf

            @php
                $fields = [
                    ['name', __('Nama lengkap'), 'text', 'name', __('Contoh: Budi Santoso'), true],
                    ['company', __('Nama perusahaan'), 'text', 'organization', __('Contoh: PT Maju Jaya (opsional)'), false],
                    ['phone', __('Nomor WhatsApp'), 'tel', 'tel', __('Contoh: 081234567890 atau +49 151 23456789'), true],
                    ['email', __('Email'), 'email', 'email', __('nama@perusahaan.co.id'), true],
                ];
            @endphp

            @foreach ($fields as [$name, $label, $type, $autocomplete, $placeholder, $required])
                <div>
                    <label for="{{ $name }}" class="label">{{ $label }} @if ($required)<span class="text-red-400">*</span>@else<span class="font-normal text-slate-500">{{ __('(opsional)') }}</span>@endif</label>
                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" autocomplete="{{ $autocomplete }}"
                           placeholder="{{ $placeholder }}" maxlength="150" class="field" @if ($required) required @endif
                           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                    @error($name) <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="label">{{ __('Password') }} <span class="text-red-400">*</span></label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required class="field" aria-describedby="password-help"
                           @error('password') aria-invalid="true" @enderror>
                    <p id="password-help" class="mt-1 text-xs text-slate-500">{{ __('Minimal 8 karakter, berisi huruf dan angka.') }}</p>
                    @error('password') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">{{ __('Ulangi password') }} <span class="text-red-400">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="field">
                </div>
            </div>

            <div>
                <label class="flex items-start gap-3 text-sm text-slate-300">
                    <input type="checkbox" name="agree" value="1" @checked(old('agree')) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-600 accent-red-600">
                    <span>{{ __('Data yang saya isi benar dan boleh digunakan PT Duta Mitra Luhur untuk memproses pesanan saya.') }}</span>
                </label>
                @error('agree') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn btn-primary w-full">{{ __('Buat Akun') }}</button>
            <p class="text-center text-sm text-slate-400">{{ __('Sudah punya akun?') }} <a href="{{ route('login') }}" class="font-bold text-red-400 hover:underline">{{ __('Login') }}</a></p>
        </form>
    </div>
</section>
@endsection
