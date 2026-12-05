<x-layouts.cabinet :title="App\Models\Role::labelFor($role->name)">
    @php
        $canUpdate = auth('cabinet')->user()->can('update', $role);
        $checkedPermissions = session()->hasOldInput() ? (array) old('permissions', []) : $grantedPermissions;
        $isClientRole = $role->guard_name === App\Models\ClientUser::GUARD;
    @endphp

    <div class="max-w-5xl mx-auto space-y-6">

        <a href="{{ route('cabinet.roles.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-navy-900 transition">
            <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i>
            Rôles et permissions
        </a>

        <x-flash />

        <section class="rounded-2xl bg-linear-to-r from-navy-900 to-navy-800 px-6 py-6 sm:px-8 text-white">
            <p class="text-xs text-white/60">{{ $isClientRole ? 'Portail client' : 'Cabinet' }}</p>
            <h2 class="mt-1 text-xl font-bold tracking-tight">{{ App\Models\Role::labelFor($role->name) }}</h2>
            <p class="mt-1 text-sm text-white/70">
                {{ $usersCount }} {{ $usersCount > 1 ? 'utilisateurs ont' : 'utilisateur a' }} ce rôle.
            </p>
        </section>

        @if ($canUpdate)
            <p class="rounded-xl bg-gold-500/10 px-4 py-3 text-sm text-gold-700 ring-1 ring-gold-500/20">
                Les changements s'appliquent immédiatement à tous les utilisateurs de ce rôle : menus, pages et boutons suivent ses droits.
            </p>
        @else
            <p class="rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-600">
                Les droits du rôle Administrateur sont verrouillés : il garde toujours l'accès à l'ensemble de l'application et à cette page.
            </p>
        @endif

        @if ($errors->has('permissions.*') || $errors->has('permissions'))
            <p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200/70">
                {{ $errors->first('permissions') ?: $errors->first('permissions.*') }}
            </p>
        @endif

        <form method="POST" action="{{ route('cabinet.roles.update', $role) }}" class="space-y-4">
            @csrf
            @method('PUT')

            @foreach ($permissionsByModule as $module => $permissions)
                <fieldset class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden" @disabled(! $canUpdate)>
                    <legend class="sr-only">{{ App\Models\Permission::MODULE_LABELS[$module] ?? $module }}</legend>
                    <div class="px-6 py-3 border-b border-slate-100">
                        <h3 class="font-semibold text-navy-900" aria-hidden="true">{{ App\Models\Permission::MODULE_LABELS[$module] ?? $module }}</h3>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-x-6 gap-y-2 px-6 py-4">
                        @foreach ($permissions as $permission)
                            <label for="permission-{{ $permission->name }}" @class([
                                'flex items-center gap-2.5 text-sm text-slate-700',
                                'cursor-pointer' => $canUpdate,
                                'opacity-70' => ! $canUpdate,
                            ])>
                                <input type="checkbox" id="permission-{{ $permission->name }}" name="permissions[]" value="{{ $permission->name }}"
                                    @checked(in_array($permission->name, $checkedPermissions, true))
                                    class="w-4 h-4 rounded border-slate-300 text-navy-900 focus:ring-gold-500/30">
                                <span>{{ $permission->action_label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            @if ($canUpdate)
                <div class="flex justify-end">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-sm font-semibold text-white transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                        Enregistrer les droits
                    </button>
                </div>
            @endif
        </form>
    </div>
</x-layouts.cabinet>
