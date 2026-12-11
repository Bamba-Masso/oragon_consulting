{{--
    Modale de confirmation pour supprimer un utilisateur du portail (administrateur seulement).
    Incluse sur la liste (une par ligne) et sur la fiche. Attend $clientUser.
    Bouton d'ouverture : data-modal-target / data-modal-toggle = "delete-client-user-{id}".
--}}
<x-confirm-modal
    :id="'delete-client-user-'.$clientUser->id"
    title="Supprimer l'utilisateur ?"
    :action="route('cabinet.client-users.destroy', $clientUser)"
    method="DELETE"
    confirm-label="Supprimer"
>
    <strong class="font-semibold text-navy-900">{{ $clientUser->full_name }}</strong> ne pourra plus se connecter à l'espace client
    et sera retiré de la liste. Les documents et réponses qu'il a envoyés restent dans les dossiers.
</x-confirm-modal>
