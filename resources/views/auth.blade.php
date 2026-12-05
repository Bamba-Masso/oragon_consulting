@php
    $isCabinet = $space === 'cabinet';
@endphp
<x-layouts.auth
    :space="$space"
    :title="'Connexion '.($isCabinet ? 'collaborateur' : 'espace client')"
    heading="Connexion"
    :description="$isCabinet
        ? 'Accédez aux dossiers et aux outils du cabinet.'
        : 'Suivez vos dossiers, déposez vos pièces et consultez vos livrables.'">

    @if (session('status'))
        <div class="mb-6">
            <x-flash />
        </div>
    @endif

    <form method="POST" action="{{ route($isCabinet ? 'cabinet.login.store' : 'client.login.store') }}" class="space-y-6" novalidate>
        @csrf

        <!-- Identifiant -->
        <div>
            <label for="login" class="block mb-2 text-sm font-medium text-navy-900">E-mail ou nom d'utilisateur</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                class="block w-full rounded-xl border bg-slate-50/50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 transition {{ $errors->has('login') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-gold-600 focus:ring-gold-500/15' }}"
                placeholder="exemple@entreprise.ci">
            @error('login')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Mot de passe -->
        <div>
            <label for="password" class="block mb-2 text-sm font-medium text-navy-900">Mot de passe</label>
            <div class="relative">
                <input type="password" id="password" name="password" required autocomplete="current-password"
                    class="block w-full rounded-xl border bg-slate-50/50 px-4 py-3 pr-12 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 transition {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-gold-600 focus:ring-gold-500/15' }}"
                    placeholder="••••••••">
                <button type="button" id="toggle-password" aria-label="Afficher le mot de passe" aria-pressed="false"
                    class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-navy-900 transition focus:outline-none">
                    <span data-password-icon="show"><i class="fa-regular fa-eye text-base" aria-hidden="true"></i></span>
                    <span data-password-icon="hide" class="hidden"><i class="fa-regular fa-eye-slash text-base" aria-hidden="true"></i></span>
                </button>
            </div>
            <div class="mt-2 flex items-start justify-between gap-3">
                @error('password')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
                <a href="{{ route($isCabinet ? 'cabinet.password.request' : 'client.password.request') }}" class="ml-auto shrink-0 text-xs font-medium text-gold-700 hover:text-gold-600 transition">Mot de passe oublié ?</a>
            </div>
        </div>

        <!-- Se souvenir de moi -->
        <label for="remember" class="flex items-center gap-2.5 text-sm text-slate-600 cursor-pointer select-none">
            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))
                class="w-4 h-4 rounded border-slate-300 text-navy-900 focus:ring-gold-500/30">
            Se souvenir de moi
        </label>

        <button type="submit" class="group w-full inline-flex justify-center items-center gap-2 px-5 py-3.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white font-semibold text-sm shadow-lg shadow-navy-900/15 transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
            Se connecter
            <i class="fa-solid fa-arrow-right text-sm text-gold-500 transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
        </button>
    </form>

    <x-slot:scripts>
        <!-- Afficher / masquer le mot de passe -->
        <script>
            document.getElementById('toggle-password').addEventListener('click', function () {
                const input = document.getElementById('password');
                const isHidden = input.type === 'password';

                input.type = isHidden ? 'text' : 'password';
                this.setAttribute('aria-pressed', String(isHidden));
                this.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
                this.querySelector('[data-password-icon="show"]').classList.toggle('hidden', isHidden);
                this.querySelector('[data-password-icon="hide"]').classList.toggle('hidden', ! isHidden);
            });
        </script>
    </x-slot:scripts>
</x-layouts.auth>
