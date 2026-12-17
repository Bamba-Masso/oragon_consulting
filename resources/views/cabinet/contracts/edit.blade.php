{{--
    Modale de modification d'un contrat, incluse sur la liste (une par ligne). Attend $contract.
    Le client et le code contrat ne changent pas. Erreurs dans le sac « updateContract » ;
    ancienne saisie et ouverture automatique seulement pour le contrat soumis (champ caché contract_id).
--}}
@php
    $modalId = 'edit-contract-'.$contract->id;
    $isSubmitted = old('contract_id') === $contract->id;
    $field = fn (string $name): string => "{$modalId}-{$name}";
@endphp
<x-modal-form
    :id="$modalId"
    :title="'Modifier le contrat '.$contract->number"
    :action="route('cabinet.contracts.update', $contract)"
    method="PUT"
    max-width="max-w-2xl"
    :auto-open="$isSubmitted && $errors->updateContract->any()"
    novalidate
>
    <input type="hidden" name="contract_id" value="{{ $contract->id }}">

    <p class="text-sm text-slate-500">
        Client : <span class="font-medium text-navy-900">{{ $contract->organization->name }}</span>.
        Quand une date de fin est saisie (CDD ou consultance), l'espace client est fermé dès le lendemain.
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-form.select name="type" :id="$field('type')" label="Type de contrat" :options="App\Models\Contract::TYPES" :value="$contract->type"
            bag="updateContract" :submitted="$isSubmitted" required />
        <x-form.input type="date" name="starts_on" :id="$field('starts_on')" label="Début du contrat" :value="$contract->starts_on->format('Y-m-d')"
            bag="updateContract" :submitted="$isSubmitted" required />
        <x-form.input type="date" name="ends_on" :id="$field('ends_on')" label="Fin du contrat" :value="$contract->ends_on?->format('Y-m-d')"
            bag="updateContract" :submitted="$isSubmitted" hint="Obligatoire pour un CDD, facultative pour une consultance." />
    </div>

    <x-form.input type="number" name="max_client_users" :id="$field('max_client_users')" label="Nombre d'accès à l'espace client" min="1" max="100"
        :value="$contract->organization->max_client_users" bag="updateContract" :submitted="$isSubmitted" required hint="Nombre maximal de comptes actifs." />
</x-modal-form>
