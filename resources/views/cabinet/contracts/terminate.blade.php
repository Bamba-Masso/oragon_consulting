{{--
    Modale de résiliation d'un contrat, incluse sur la liste (une par ligne). Attend $contract.
    Erreurs dans le sac « terminateContract » ; ouverture automatique seulement pour le contrat soumis (champ caché contract_id).
--}}
@php
    $modalId = 'terminate-contract-'.$contract->id;
    $isSubmitted = old('contract_id') === $contract->id;
@endphp
<x-modal-form
    :id="$modalId"
    :title="'Résilier le contrat '.$contract->number"
    :action="route('cabinet.contracts.terminate', $contract)"
    method="PATCH"
    submit-label="Résilier"
    max-width="max-w-lg"
    :auto-open="$isSubmitted && $errors->terminateContract->any()"
    novalidate
>
    <input type="hidden" name="contract_id" value="{{ $contract->id }}">

    <p class="text-sm text-slate-500">
        Client : <span class="font-medium text-navy-900">{{ $contract->organization->name }}</span>.
        À partir de la date de résiliation, ses utilisateurs ne peuvent plus accéder à l'espace client.
    </p>

    <x-form.input type="date" name="terminated_on" :id="$modalId.'-terminated_on'" label="Date de résiliation" :value="today()->format('Y-m-d')"
        bag="terminateContract" :submitted="$isSubmitted" required />
</x-modal-form>
