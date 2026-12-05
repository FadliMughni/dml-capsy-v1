@extends('layouts.app')

@section('title', __('Member Portal').' - PT Duta Mitra Luhur')

{{-- Member Portal (login & pelacakan pesanan) belum dibangun. Halaman ini mencegah tautan navigasi mati. --}}
@section('content')
<section class="section">
    <div class="container-page max-w-2xl text-center">
        <p class="eyebrow">{{ __('Member Portal') }}</p>
        <h1 class="section-title">{{ __('Pelacakan pesanan untuk member segera hadir') }}</h1>
        <p class="section-lead mx-auto">
            {{ __('Nantinya member dapat masuk untuk memantau status pesanan. Sementara ini, Anda tetap bisa memesan tanpa akun melalui Daftar Permintaan, dan menanyakan status pesanan ke Tim Marketing dengan menyebutkan nomor permintaan (LOI) Anda.') }}
        </p>
        <div class="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary">{{ __('Jelajahi Katalog') }}</a>
            <a href="{{ route('order-list.index') }}" class="btn-link">{{ __('Lihat Daftar Permintaan') }}</a>
        </div>
    </div>
</section>
@endsection
