<x-layouts.cabinet title="Annonces">
    @php
        $editedAnnouncementId = $errors->updateAnnouncement->any() ? old('announcement_id') : null;
    @endphp

    <div class="space-y-6">

        <x-flash />

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            {{-- Filtre par statut --}}
            <form method="GET" action="{{ route('cabinet.announcements.index') }}" class="flex gap-3">
                <label for="status" class="sr-only">Statut</label>
                <select id="status" name="status"
                    class="sm:w-56 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                    <option value="">Toutes les annonces</option>
                    @foreach ($statusFilters as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                    Filtrer
                </button>
            </form>

            @can('create', App\Models\Announcement::class)
                <button data-modal-target="create-announcement-modal" data-modal-toggle="create-announcement-modal" type="button"
                    class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                    <i class="fa-solid fa-plus text-sm text-gold-500" aria-hidden="true"></i>
                    Nouvelle annonce
                </button>
            @endcan
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            @if ($announcements->isEmpty())
                <div class="px-6 py-16 text-center">
                    <p class="text-sm font-medium text-navy-900">Aucune annonce</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $status !== '' ? 'Modifiez votre filtre.' : 'Les annonces créées apparaîtront ici.' }}</p>
                </div>
            @else
                <table class="w-full table-fixed text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Annonce</th>
                            <th scope="col" class="hidden lg:table-cell w-40 px-3 py-2.5">Créée le</th>
                            <th scope="col" class="hidden md:table-cell w-28 px-3 py-2.5">Statut</th>
                            <th scope="col" class="w-36 px-5 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($announcements as $announcement)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-navy-900 truncate">{{ $announcement->title }}</p>
                                    @if ($announcement->content)
                                        <p class="text-xs text-slate-500 truncate">{{ $announcement->content }}</p>
                                    @endif
                                    @if ($announcement->link_url)
                                        <a href="{{ $announcement->link_url }}" target="_blank" rel="noopener" class="block text-xs text-gold-700 hover:text-gold-600 truncate transition">{{ $announcement->link_url }}</a>
                                    @endif
                                </td>
                                <td class="hidden lg:table-cell px-3 py-3 text-slate-600">
                                    {{ $announcement->created_at->format('d/m/Y') }}
                                    @if ($announcement->creator)
                                        <span class="block text-xs text-slate-500 truncate">par {{ $announcement->creator->full_name }}</span>
                                    @endif
                                </td>
                                <td class="hidden md:table-cell px-3 py-3">
                                    <x-organization-status :active="$announcement->is_active" active-label="Active" inactive-label="Désactivée" />
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @can('update', $announcement)
                                            <button type="button" data-modal-target="edit-announcement-{{ $announcement->id }}" data-modal-toggle="edit-announcement-{{ $announcement->id }}"
                                                title="Modifier" aria-label="Modifier l'annonce {{ $announcement->title }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                                <i class="fa-regular fa-pen-to-square text-sm" aria-hidden="true"></i>
                                            </button>

                                            <form method="POST" action="{{ route('cabinet.announcements.activation', $announcement) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="{{ $announcement->is_active ? 'Masquer' : 'Afficher' }}"
                                                    aria-label="{{ $announcement->is_active ? 'Masquer' : 'Afficher' }} l'annonce {{ $announcement->title }}"
                                                    class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                                    @if ($announcement->is_active)
                                                        <i class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                                                    @else
                                                        <i class="fa-regular fa-eye text-sm" aria-hidden="true"></i>
                                                    @endif
                                                </button>
                                            </form>
                                        @endcan

                                        @can('delete', $announcement)
                                            <button type="button" data-modal-target="delete-announcement-{{ $announcement->id }}" data-modal-toggle="delete-announcement-{{ $announcement->id }}"
                                                title="Supprimer" aria-label="Supprimer l'annonce {{ $announcement->title }}"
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

                {{-- Modales (hors du tableau : une div n'a pas sa place dans un tbody) --}}
                @foreach ($announcements as $announcement)
                    @can('update', $announcement)
                        <x-modal-form :id="'edit-announcement-'.$announcement->id" title="Modifier l'annonce" max-width="max-w-lg"
                            :action="route('cabinet.announcements.update', $announcement)" method="PUT"
                            :auto-open="$editedAnnouncementId === $announcement->id">
                            <input type="hidden" name="announcement_id" value="{{ $announcement->id }}">
                            @include('cabinet.announcements.partials.form-fields', [
                                'announcement' => $announcement,
                                'bag' => 'updateAnnouncement',
                                'idPrefix' => 'edit-'.$announcement->id.'-',
                                'submitted' => $editedAnnouncementId === $announcement->id,
                            ])
                        </x-modal-form>
                    @endcan
                    @can('delete', $announcement)
                        <x-confirm-modal :id="'delete-announcement-'.$announcement->id" title="Supprimer l'annonce ?"
                            :action="route('cabinet.announcements.destroy', $announcement)" method="DELETE" confirm-label="Supprimer">
                            L'annonce « {{ $announcement->title }} » sera définitivement supprimée.
                        </x-confirm-modal>
                    @endcan
                @endforeach

                @if ($announcements->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">{{ $announcements->links() }}</div>
                @endif
            @endif
        </div>
    </div>

    @can('create', App\Models\Announcement::class)
        <x-modal-form id="create-announcement-modal" title="Nouvelle annonce" max-width="max-w-lg" submit-label="Créer l'annonce"
            :action="route('cabinet.announcements.store')" :auto-open="$errors->storeAnnouncement->any()">
            @include('cabinet.announcements.partials.form-fields', [
                'announcement' => null,
                'bag' => 'storeAnnouncement',
                'idPrefix' => 'create-',
                'submitted' => $errors->storeAnnouncement->any(),
            ])
        </x-modal-form>
    @endcan
</x-layouts.cabinet>
