<x-layouts.cabinet title="Rôles et permissions">
    @php
        $renamedRoleId = $errors->renameRole->any() ? old('role_id') : null;
    @endphp

    <div class="space-y-6">

        <x-flash />

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-sm text-slate-500">
                Chaque collaborateur a un rôle, et chaque rôle donne accès à un ensemble de pages et d'actions.
                Ouvrez un rôle pour régler ses droits.
            </p>

            @can('create', App\Models\Role::class)
                <button data-modal-target="create-role-modal" data-modal-toggle="create-role-modal" type="button"
                    class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                    <i class="fa-solid fa-plus text-sm text-gold-500" aria-hidden="true"></i>
                    Nouveau rôle
                </button>
            @endcan
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <table class="w-full table-fixed text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-2.5">Rôle</th>
                        <th scope="col" class="hidden sm:table-cell w-36 px-3 py-2.5">Espace</th>
                        <th scope="col" class="hidden md:table-cell w-32 px-3 py-2.5">Utilisateurs</th>
                        <th scope="col" class="hidden md:table-cell w-32 px-3 py-2.5">Permissions</th>
                        <th scope="col" class="w-52 px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($roles as $role)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3">
                                <a href="{{ route('cabinet.roles.show', $role) }}" class="block font-medium text-navy-900 truncate hover:text-gold-700 transition">{{ $role->displayLabel() }}</a>
                                @if ($role->name === App\Policies\RolePolicy::ADMINISTRATOR_ROLE)
                                    <p class="text-xs text-slate-400">Droits verrouillés</p>
                                @endif
                            </td>
                            <td class="hidden sm:table-cell px-3 py-3">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $role->guard_name === App\Models\ClientUser::GUARD ? 'Portail client' : 'Cabinet' }}
                                </span>
                            </td>
                            <td class="hidden md:table-cell px-3 py-3 text-slate-600">{{ (int) ($usersCountByRole[$role->id] ?? 0) }}</td>
                            <td class="hidden md:table-cell px-3 py-3 text-slate-600">{{ $role->permissions_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('cabinet.roles.show', $role) }}" class="mr-1 text-xs font-medium text-gold-700 hover:text-gold-600 transition">
                                        {{ auth('cabinet')->user()->can('update', $role) ? 'Gérer les droits' : 'Voir les droits' }}
                                    </a>

                                    @can('rename', $role)
                                        <button type="button" data-modal-target="rename-role-{{ $role->id }}" data-modal-toggle="rename-role-{{ $role->id }}"
                                            title="Modifier le nom" aria-label="Modifier le nom du rôle {{ $role->displayLabel() }}"
                                            class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                            <i class="fa-regular fa-pen-to-square text-sm" aria-hidden="true"></i>
                                        </button>
                                    @endcan

                                    @can('delete', $role)
                                        <button type="button" data-modal-target="delete-role-{{ $role->id }}" data-modal-toggle="delete-role-{{ $role->id }}"
                                            title="Supprimer" aria-label="Supprimer le rôle {{ $role->displayLabel() }}"
                                            class="p-2 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600 transition">
                                            <i class="fa-regular fa-trash-can text-sm" aria-hidden="true"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modales (hors du tableau : une div n'a pas sa place dans un tbody) --}}
    @foreach ($roles as $role)
        @can('rename', $role)
            <x-modal-form :id="'rename-role-'.$role->id" title="Modifier le rôle"
                :action="route('cabinet.roles.rename', $role)" method="PATCH"
                :auto-open="$renamedRoleId === $role->id">
                <input type="hidden" name="role_id" value="{{ $role->id }}">
                <x-form.input name="label" :id="'rename-'.$role->id.'-label'" label="Nom du rôle" :value="$role->displayLabel()"
                    bag="renameRole" :submitted="$renamedRoleId === $role->id" maxlength="60" required
                    hint="Ses droits et ses utilisateurs ne changent pas." />
            </x-modal-form>
        @endcan
        @can('delete', $role)
            <x-confirm-modal :id="'delete-role-'.$role->id" title="Supprimer le rôle ?"
                :action="route('cabinet.roles.destroy', $role)" method="DELETE" confirm-label="Supprimer">
                Le rôle « {{ $role->displayLabel() }} » et ses droits seront définitivement supprimés.
                Un rôle encore attribué à un collaborateur ne peut pas être supprimé.
            </x-confirm-modal>
        @endcan
    @endforeach

    @can('create', App\Models\Role::class)
        <x-modal-form id="create-role-modal" title="Nouveau rôle" submit-label="Créer le rôle"
            :action="route('cabinet.roles.store')" :auto-open="$errors->storeRole->any()">
            <x-form.input name="label" id="create-role-label" label="Nom du rôle" placeholder="Ex. Assistant comptable"
                bag="storeRole" :submitted="$errors->storeRole->any()" maxlength="60" required
                hint="Vous cocherez ses droits à l'étape suivante." />
        </x-modal-form>
    @endcan
</x-layouts.cabinet>
