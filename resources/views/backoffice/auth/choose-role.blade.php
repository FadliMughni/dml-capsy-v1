<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Pilih Peran · Backoffice Duta Rubber</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-dml.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body{font-family:'Plus Jakarta Sans',ui-sans-serif,system-ui,sans-serif}</style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4">
<main class="w-full max-w-lg">
    <div class="text-center mb-6">
        <img src="{{ asset('images/brand/logo-dml.png') }}" alt="Logo PT Duta Mitra Luhur" width="80" height="80" class="mx-auto w-20 h-20">
        <h1 class="mt-3 text-2xl font-extrabold">Masuk sebagai</h1>
        <p class="text-sm text-slate-600 mt-1">
            Halo, <strong class="text-slate-900">{{ auth()->user()->name }}</strong>. Akun Anda memegang {{ $roles->count() }} peran.
            Pilih peran untuk mulai bekerja — bisa diganti kapan saja lewat tombol peran di header.
        </p>
    </div>

    <ul class="space-y-3">
        @foreach ($roles as $role)
            <li>
                <form method="POST" action="{{ route('backoffice.roles.switch') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ $role->value }}">
                    <button type="submit"
                            class="w-full text-left bg-white rounded-2xl border p-5 hover:border-red-600 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-red-600 {{ $activeRole === $role ? 'border-red-600 ring-1 ring-red-600' : 'border-slate-200' }}">
                        <span class="flex items-center justify-between gap-3">
                            <span class="text-lg font-bold">{{ $role->label() }}</span>
                            @if ($activeRole === $role)
                                <span class="text-xs font-bold text-red-700">Peran aktif</span>
                            @else
                                <span class="text-sm font-semibold text-red-700" aria-hidden="true">Masuk &rarr;</span>
                            @endif
                        </span>
                        <span class="block mt-1 text-sm text-slate-600">{{ $role->description() }}</span>
                    </button>
                </form>
            </li>
        @endforeach
    </ul>

    <form method="POST" action="{{ route('backoffice.logout') }}" class="text-center mt-6">
        @csrf
        <button type="submit" class="text-sm text-slate-700 hover:text-red-700 underline">Bukan Anda? Keluar</button>
    </form>
</main>
</body>
</html>
