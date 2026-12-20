@extends('layouts.backoffice')
@section('title', 'Ubah Member '.$member->name)
@section('heading', 'Ubah Data Member')

@php($input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-600')

@section('content')
<nav class="text-sm mb-4" aria-label="Breadcrumb">
    <a href="{{ route('backoffice.marketing.members.show', $member) }}" class="text-red-700 font-semibold hover:underline">&larr; Kembali ke detail member</a>
</nav>

<form method="POST" action="{{ route('backoffice.marketing.members.update', $member) }}" class="bg-white rounded-xl border border-slate-200 p-5 max-w-2xl grid gap-4 sm:grid-cols-2">
    @csrf @method('PUT')
    @foreach ([['name', 'Nama lengkap', true], ['company', 'Perusahaan', false], ['phone', 'WhatsApp', true], ['email', 'Email', true]] as [$field, $label, $required])
        <div>
            <label for="{{ $field }}" class="block text-sm font-semibold mb-1">{{ $label }} @if ($required)<span class="text-red-700">*</span>@endif</label>
            <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field, $member->$field) }}" maxlength="150" @if ($required) required @endif class="{{ $input }}">
            @error($field) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <div class="sm:col-span-2">
        <button type="submit" class="rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold px-5 py-2.5 text-sm">Simpan</button>
    </div>
</form>
@endsection
