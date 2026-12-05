{{-- Messages de confirmation (session « status ») et d'erreur (session « error »). --}}
@if (session('status'))
    <div role="status" class="flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200/70">
        <i class="fa-regular fa-circle-check text-base shrink-0 text-emerald-600" aria-hidden="true"></i>
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div role="alert" class="flex items-center gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200/70">
        <i class="fa-solid fa-circle-exclamation text-base shrink-0 text-red-600" aria-hidden="true"></i>
        {{ session('error') }}
    </div>
@endif
