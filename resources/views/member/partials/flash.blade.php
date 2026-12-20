@if (session('success'))
    <div class="mb-6 rounded-xl border border-emerald-400/40 bg-emerald-400/10 px-4 py-3 text-sm font-semibold text-emerald-300" role="status">
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-6 rounded-xl border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm font-semibold text-red-300" role="alert">
        {{ session('error') }}
    </div>
@endif
