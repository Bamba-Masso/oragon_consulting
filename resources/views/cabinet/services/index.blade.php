<x-layouts.cabinet title="Services">
    @php
        $editedServiceId = $errors->updateService->any() ? old('service_id') : null;
    @endphp

    <div class="space-y-6">

        <x-flash />

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            {{-- Recherche --}}
            <form method="GET" action="{{ route('cabinet.services.index') }}" class="flex gap-3 w-full sm:max-w-md">
                <label for="search" class="sr-only">Rechercher</label>
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass text-sm absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                    <input type="search" id="search" name="search" value="{{ $search }}" placeholder="Nom ou description du service…"
                        class="block w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                    Rechercher
                </button>
            </form>

            @can('create', App\Models\Service::class)
                <button data-modal-target="create-service-modal" data-modal-toggle="create-service-modal" type="button"
                    class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                    <i class="fa-solid fa-plus text-sm text-gold-500" aria-hidden="true"></i>
                    Nouveau service
                </button>
            @endcan
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            @if ($services->isEmpty())
                <div class="px-6 py-16 text-center">
                    <p class="text-sm font-medium text-navy-900">Aucun service</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $search !== '' ? 'Modifiez votre recherche.' : 'Les services ajoutés apparaîtront ici.' }}</p>
                </div>
            @else
                <table class="w-full table-fixed text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Service</th>
                            <th scope="col" class="hidden md:table-cell w-36 px-3 py-2.5">Contrats</th>
                            <th scope="col" class="w-28 px-5 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($services as $service)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-navy-900 truncate">{{ $service->name }}</p>
                                    @if ($service->description)
                                        <p class="text-xs text-slate-500 truncate">{{ $service->description }}</p>
                                    @endif
                                </td>
                                <td class="hidden md:table-cell px-3 py-3 text-slate-600">
                                    {{ $service->contract_services_count }} souscription(s)
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @can('update', $service)
                                            <button type="button" data-modal-target="edit-service-{{ $service->id }}" data-modal-toggle="edit-service-{{ $service->id }}"
                                                title="Modifier" aria-label="Modifier le service {{ $service->name }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                                <i class="fa-regular fa-pen-to-square text-sm" aria-hidden="true"></i>
                                            </button>
                                        @endcan

                                        @can('delete', $service)
                                            <button type="button" data-modal-target="delete-service-{{ $service->id }}" data-modal-toggle="delete-service-{{ $service->id }}"
                                                title="Supprimer" aria-label="Supprimer le service {{ $service->name }}"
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
                @foreach ($services as $service)
                    @can('update', $service)
                        <x-modal-form :id="'edit-service-'.$service->id" title="Modifier le service" max-width="max-w-lg"
                            :action="route('cabinet.services.update', $service)" method="PUT"
                            :auto-open="$editedServiceId === $service->id">
                            <input type="hidden" name="service_id" value="{{ $service->id }}">
                            @include('cabinet.services.partials.form-fields', [
                                'service' => $service,
                                'bag' => 'updateService',
                                'idPrefix' => 'edit-'.$service->id.'-',
                                'submitted' => $editedServiceId === $service->id,
                            ])
                        </x-modal-form>
                    @endcan
                    @can('delete', $service)
                        <x-confirm-modal :id="'delete-service-'.$service->id" title="Supprimer le service ?"
                            :action="route('cabinet.services.destroy', $service)" method="DELETE" confirm-label="Supprimer">
                            Le service « {{ $service->name }} » sera retiré du catalogue.
                            Un service déjà souscrit dans un contrat ne peut pas être supprimé.
                        </x-confirm-modal>
                    @endcan
                @endforeach

                @if ($services->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">{{ $services->links() }}</div>
                @endif
            @endif
        </div>
    </div>

    @can('create', App\Models\Service::class)
        <x-modal-form id="create-service-modal" title="Nouveau service" max-width="max-w-lg" submit-label="Ajouter le service"
            :action="route('cabinet.services.store')" :auto-open="$errors->storeService->any()">
            @include('cabinet.services.partials.form-fields', [
                'service' => null,
                'bag' => 'storeService',
                'idPrefix' => 'create-',
                'submitted' => $errors->storeService->any(),
            ])
        </x-modal-form>
    @endcan
</x-layouts.cabinet>
