<x-layouts.cabinet title="Rôles et permissions">
    <div class="space-y-6">

        <x-flash />

        <p class="text-sm text-slate-500">
            Chaque collaborateur a un rôle, et chaque rôle donne accès à un ensemble de pages et d'actions.
            Ouvrez un rôle pour régler ses droits.
        </p>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <table class="w-full table-fixed text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-2.5">Rôle</th>
                        <th scope="col" class="hidden sm:table-cell w-36 px-3 py-2.5">Espace</th>
                        <th scope="col" class="hidden md:table-cell w-32 px-3 py-2.5">Utilisateurs</th>
                        <th scope="col" class="hidden md:table-cell w-32 px-3 py-2.5">Permissions</th>
                        <th scope="col" class="w-32 px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($roles as $role)
                        @php
                            $usersCount = (int) ($usersCountByRole[$role->id] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3">
                                <a href="{{ route('cabinet.roles.show', $role) }}" class="block font-medium text-navy-900 truncate hover:text-gold-700 transition">{{ App\Models\Role::labelFor($role->name) }}</a>
                                @if ($role->name === App\Policies\RolePolicy::ADMINISTRATOR_ROLE)
                                    <p class="text-xs text-slate-400">Droits verrouillés</p>
                                @endif
                            </td>
                            <td class="hidden sm:table-cell px-3 py-3">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $role->guard_name === App\Models\ClientUser::GUARD ? 'Portail client' : 'Cabinet' }}
                                </span>
                            </td>
                            <td class="hidden md:table-cell px-3 py-3 text-slate-600">{{ $usersCount }}</td>
                            <td class="hidden md:table-cell px-3 py-3 text-slate-600">{{ $role->permissions_count }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('cabinet.roles.show', $role) }}" class="text-xs font-medium text-gold-700 hover:text-gold-600 transition">
                                    {{ auth('cabinet')->user()->can('update', $role) ? 'Gérer les droits' : 'Voir les droits' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.cabinet>
