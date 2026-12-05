<x-layouts.cabinet title="Mon profil">
    @php
        $role = $user->getRoleNames()->first();
    @endphp

    <x-profile-page
        :user="$user"
        :badge="$role ? ucfirst($role) : null"
        note="L'e-mail et le nom d'utilisateur sont gérés par l'administrateur."
        update-route="cabinet.profile.update"
        password-route="cabinet.profile.password">
        <x-image-upload
            name="signature"
            title="Ma signature"
            description="Votre signature est apposée sur les documents que vous établissez. Elle n'est visible que par vous."
            :image-url="$user->signature_path ? route('cabinet.profile.signature') : null"
            :upload-action="route('cabinet.profile.signature.update')"
            :delete-action="route('cabinet.profile.signature.destroy')" />
    </x-profile-page>
</x-layouts.cabinet>
