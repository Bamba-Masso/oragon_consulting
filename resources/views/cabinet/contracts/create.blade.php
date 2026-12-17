
@php
    $isSubmitted = $errors->storeContract->any();
    $selectedServices = collect($isSubmitted ? old('services', []) : []);
@endphp
<x-modal-form
    id="create-contract-modal"
    title="Nouveau contrat"
    :action="route('cabinet.contracts.store')"
    submit-label="Créer le contrat"
    max-width="max-w-2xl"
    :auto-open="$isSubmitted || $organizationsWithoutContract->has($selectedOrganizationId)"
    novalidate
>
    @if ($organizationsWithoutContract->isEmpty())
        <p class="text-sm text-slate-500">Tous les clients ont déjà un contrat. Créez d'abord le client depuis la page « Clients ».</p>
    @endif

    <x-form.select name="organization_id" label="Client" :options="$organizationsWithoutContract" :value="$selectedOrganizationId"
        placeholder="Choisir un client…" bag="storeContract" :submitted="$isSubmitted" required />

    

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-form.select name="type" label="Type de contrat" :options="App\Models\Contract::TYPES" :value="App\Models\Contract::OPEN_ENDED" bag="storeContract" :submitted="$isSubmitted" required />
        <x-form.input type="date" name="starts_on" label="Début du contrat" :value="today()->format('Y-m-d')" bag="storeContract" :submitted="$isSubmitted" required />
        <x-form.input type="date" name="ends_on" label="Fin du contrat" bag="storeContract" :submitted="$isSubmitted" hint="Obligatoire pour un CDD, facultative pour une consultance." />
    </div>

    <x-form.input type="number" name="max_client_users" label="Nombre d'accès à l'espace client" min="1" max="100"
        :value="App\Models\Organization::DEFAULT_MAX_CLIENT_USERS" bag="storeContract" :submitted="$isSubmitted" required hint="Nombre maximal de comptes actifs." />

    {{-- <div>
        <p class="mb-2 text-sm font-medium text-navy-900">Services souscrits</p>
        @if ($services->isEmpty())
            <p class="text-sm text-slate-500">Aucun service dans le catalogue pour le moment. Vous pourrez en ajouter au contrat depuis la fiche du client.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach ($services as $serviceId => $serviceName)
                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 cursor-pointer hover:bg-slate-50 transition">
                        <input type="checkbox" name="services[]" value="{{ $serviceId }}" @checked($selectedServices->contains($serviceId))
                            class="w-4 h-4 rounded border-slate-300 text-navy-900 focus:ring-gold-500/30">
                        {{ $serviceName }}
                    </label>
                @endforeach
            </div>
            @if ($errors->storeContract->has('services.*'))
                <p class="mt-2 text-xs text-red-600">{{ $errors->storeContract->first('services.*') }}</p>
            @endif
        @endif
    </div> --}}
</x-modal-form>
