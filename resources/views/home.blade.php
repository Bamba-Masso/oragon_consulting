<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ config('app.name', 'Cabinet Conseil & Expertise') }} — Comptabilité, Fiscalité & Audit</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://kit.fontawesome.com/55f637bece.js" crossorigin="anonymous"></script>

    {{-- Case « Je ne suis pas un robot » du formulaire de contact --}}
    <script src="https://www.google.com/recaptcha/api.js?hl=fr" async defer></script>

    {{-- Apparition au défilement : activée seulement si le navigateur la permet et si le visiteur n'a pas réduit les animations. --}}
    <script>
        if ('IntersectionObserver' in window && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('reveal-ready');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-gold-600 selection:text-white">
@php
    /*
     * Offres du cabinet (plaquette Oragon Consulting). La clé sert aussi de valeur
     * aux listes « Type de besoin » de la recherche et « Domaine concerné » du formulaire de contact.
     */
    $services = [
        [
            'key' => 'comptabilite',
            'label' => 'Comptabilité',
            'title' => 'La Comptabilité',
            'icon' => 'fa-solid fa-calculator',
            'summary' => 'Vos opérations enregistrées avec rigueur, analysées et expliquées.',
            'items' => [
                'Comptabilisation des opérations d\'achats et de ventes (services), jour par jour ou mois par mois',
                'Analyse des données comptables au mois, au trimestre et au semestre',
                'Rapport et interprétation comptable mensuel, trimestriel et annuel',
            ],
        ],
        [
            'key' => 'finance',
            'label' => 'Finance',
            'title' => 'La Finance',
            'icon' => 'fa-solid fa-chart-line',
            'summary' => 'Des analyses et des rapports pour piloter votre entreprise en connaissance de cause.',
            'items' => [
                'Analyse financière des données',
                'Gestion financière',
                'Interprétation financière',
                'Rapport financier',
            ],
        ],
        [
            'key' => 'fiscalite',
            'label' => 'Fiscalité',
            'title' => 'La Fiscalité',
            'icon' => 'fa-solid fa-receipt',
            'summary' => 'Vos déclarations à jour, vos risques maîtrisés et votre fiscalité optimisée.',
            'items' => [
                'Déclarations TEE, RME, TVA, TSE, IRVM, IBIC, IMF, Patentes, Foncier, ITS, FDFP et divers autres impôts',
                'Gestion des contentieux fiscaux',
                'Optimisation fiscale',
                'Rapports et interprétations fiscales',
                'Prévention des conflits et gestion de la fraude fiscale',
            ],
        ],
        [
            'key' => 'audit',
            'label' => 'Audit et contrôle de gestion',
            'title' => 'L\'Audit et le Contrôle de Gestion',
            'icon' => 'fa-solid fa-magnifying-glass-chart',
            'summary' => 'Un regard indépendant sur vos comptes, votre fiscalité et votre gestion sociale.',
            'items' => [
                'Audit comptable',
                'Audit financier',
                'Audit fiscal',
                'Audit social',
            ],
        ],
        [
            'key' => 'administration',
            'label' => 'Administration d\'entreprises',
            'title' => 'L\'Administration d\'entreprises',
            'icon' => 'fa-solid fa-briefcase',
            'summary' => 'Nous prenons en charge vos tâches administratives pour que vous vous consacriez à votre métier.',
            'items' => [
                'Externalisation de la paie',
                'Inventaire externalisé',
                'Gestion des ressources humaines et recrutement',
                'Conseils et formations',
                'Création d\'entreprises : SARL, SA, SAS, SNC, SCS, SCOOPS, ONG',
            ],
        ],
        [
            'key' => 'autres',
            'label' => 'Autres services',
            'title' => 'Autres Services',
            'icon' => 'fa-solid fa-layer-group',
            'summary' => 'Un accompagnement sur mesure pour structurer et développer votre entreprise.',
            'items' => [
                'Normes et amélioration des outils de travail en entreprise',
                'Recyclage et gestion des tâches et fonctions de direction',
                'Gestion des directives et projets d\'entreprise',
                'Orientation comptable, financière, sociale et administrative',
                'Montage de dossiers (plan de financement, business plan)',
                'Paramétrage et conception de logiciels',
                'Formation personnalisée',
                'Conseil',
            ],
        ],
    ];

    /* Bandeau défilant : secteurs servis, normes appliquées et formes d'entreprise accompagnées. */
    $highlights = [
        ['fa-solid fa-store', 'Commerce'],
        ['fa-solid fa-industry', 'Industrie'],
        ['fa-solid fa-helmet-safety', 'BTP'],
        ['fa-solid fa-seedling', 'Agriculture'],
        ['fa-solid fa-scale-balanced', 'Normes OHADA'],
        ['fa-solid fa-scale-balanced', 'Normes IFRS'],
        ['fa-regular fa-building', 'SA'],
        ['fa-regular fa-building', 'SARL'],
        ['fa-regular fa-building', 'SAS'],
        ['fa-regular fa-building', 'SNC'],
        ['fa-regular fa-building', 'SCS'],
        ['fa-solid fa-people-group', 'SCOOPS'],
        ['fa-solid fa-people-group', 'Coopératives'],
        ['fa-solid fa-hand-holding-heart', 'ONG'],
    ];
@endphp

    <!-- =================================================================
         1. BARRE DE NAVIGATION FLOTTANTE (NAVBAR)
    ================================================================== -->
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-200/80 transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                
                <!-- Logo depuis le dossier public -->
                <a href="{{ url('/') }}" class="flex items-center gap-3 focus:outline-none">
                    <img src="{{ asset('logo.png') }}" alt="Oragon Consulting" class="h-16 w-auto object-contain">
                </a>

                <!-- Menu Desktop -->
                <nav class="hidden md:flex items-center space-x-8 text-sm font-semibold text-slate-600">
                    <a href="#a-propos" class="hover:text-navy-900 transition">Le Cabinet</a>
                    <a href="#services" class="hover:text-navy-900 transition">Nos Services</a>
                    <a href="#fonctionnement" class="hover:text-navy-900 transition">Notre Approche</a>
                    <a href="#contact" class="hover:text-navy-900 transition">Contact</a>
                </nav>

                <!-- Boutons d'accès (Portail Client & Cabinet) -->
                <div class="hidden md:flex items-center gap-3">
                    @auth('client')
                        <a href="{{ route('client.dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                            <span>Mon Espace Client</span>
                            <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                        </a>
                    @elseauth('cabinet')
                        <a href="{{ route('cabinet.dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold shadow-sm transition">
                            <span>Tableau de bord Cabinet</span>
                            <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                        </a>
                    @else
                        <!-- Dropdown Flowbite : choix de l'espace de connexion -->
                        <button id="loginDropdownButton" data-dropdown-toggle="loginDropdown" data-dropdown-placement="bottom-end" type="button" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold shadow-md shadow-navy-900/10 transition focus:outline-none focus:ring-4 focus:ring-navy-900/20">
                            <i class="fa-solid fa-lock text-sm text-gold-500" aria-hidden="true"></i>
                            <span>Se connecter</span>
                            <i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i>
                        </button>

                        <div id="loginDropdown" class="z-50 hidden w-60 bg-white rounded-xl shadow-lg border border-slate-200/80">
                            <ul class="p-2 text-sm text-slate-700" aria-labelledby="loginDropdownButton">
                                <li>
                                    <a href="{{ route('client.login') }}" class="flex flex-col px-3 py-2.5 rounded-lg hover:bg-slate-50 transition">
                                        <span class="font-semibold text-navy-900">Espace client</span>
                                        <span class="text-xs text-slate-500">Suivre vos dossiers et documents</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('cabinet.login') }}" class="flex flex-col px-3 py-2.5 rounded-lg hover:bg-slate-50 transition">
                                        <span class="font-semibold text-navy-900">Collaborateur</span>
                                        <span class="text-xs text-slate-500">Membres du cabinet</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endauth
                </div>

                <!-- Bouton Menu Mobile -->
                <div class="md:hidden">
                    <button id="mobile-menu-btn" type="button" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none">
                        <i class="fa-solid fa-bars text-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu Mobile Déroulant -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-slate-100 px-4 pt-3 pb-6 space-y-3 shadow-lg">
            <a href="#a-propos" class="block py-2 text-base font-medium text-slate-700">Le Cabinet</a>
            <a href="#services" class="block py-2 text-base font-medium text-slate-700">Nos Services</a>
            <a href="#fonctionnement" class="block py-2 text-base font-medium text-slate-700">Notre Approche</a>
            <a href="#contact" class="block py-2 text-base font-medium text-slate-700">Contact</a>
            <div class="pt-3 border-t border-slate-100 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Se connecter</p>
                <a href="{{ route('client.login') }}" class="w-full flex justify-center items-center px-5 py-3 rounded-xl bg-navy-900 text-white font-semibold">Espace client</a>
                <a href="{{ route('cabinet.login') }}" class="w-full flex justify-center items-center px-5 py-3 rounded-xl border border-slate-200 text-navy-900 font-semibold">Collaborateur</a>
            </div>
        </div>
    </header>

    <!-- =================================================================
         2. SECTION HERO (PHOTO PLEINE LARGEUR + RECHERCHE DE SOLUTION)
    ================================================================== -->
    <section class="relative overflow-hidden bg-navy-950">
        <img src="https://images.unsplash.com/photo-1573164713988-8665fc963095?auto=format&fit=crop&w=1920&q=80"
             alt="" class="absolute inset-0 w-full h-full object-cover object-right">
        <div class="absolute inset-0 bg-linear-to-r from-navy-950 via-navy-950/85 to-navy-950/10"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-40 lg:pt-24 lg:pb-48">
            <div class="max-w-2xl space-y-6">
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200" data-reveal>
                    <i class="fa-solid fa-chevron-right text-[10px] text-gold-500" aria-hidden="true"></i>
                    Expertise comptable, fiscale & RH
                </p>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white tracking-tight leading-[1.1]" data-reveal style="--reveal-delay: 100ms">
                    <span class="sr-only">Des solutions comptables, fiscales, financières, d'audit et RH pour un avenir serein</span>
                    <span aria-hidden="true">
                        Des solutions
                        <span class="inline-block text-gold-500 transition duration-300" data-rotating-words='["comptables", "fiscales", "financières", "d&apos;audit", "RH"]'>comptables</span>
                        <br>pour un avenir serein
                    </span>
                </h1>

                <p class="text-base sm:text-lg text-slate-200 max-w-xl leading-relaxed" data-reveal style="--reveal-delay: 200ms">
                    Oragon Consulting vous apporte des solutions innovantes et personnalisées pour simplifier la gestion
                    de votre entreprise : comptabilité, fiscalité, finance, audit et ressources humaines.
                </p>

                <div class="flex flex-col sm:flex-row gap-3 pt-2" data-reveal style="--reveal-delay: 300ms">
                    <a href="#services" class="inline-flex justify-center items-center gap-2 px-6 py-3 rounded-lg bg-gold-600 hover:bg-gold-700 text-white font-semibold text-sm transition">
                        Nos services
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                    <a href="#contact" class="inline-flex justify-center items-center px-6 py-3 rounded-lg border border-white/70 hover:bg-white/10 text-white font-semibold text-sm transition">
                        Nous contacter
                    </a>
                </div>
            </div>
        </div>

        <!-- Carte flottante : horaires de consultation -->
        <div class="float-soft hidden lg:block absolute right-8 xl:right-16 bottom-36 w-64 rounded-2xl bg-navy-900/95 p-5 text-white shadow-2xl ring-1 ring-white/10">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-xl bg-white/10 text-gold-500 flex items-center justify-center shrink-0">
                    <i class="fa-regular fa-calendar-check text-lg" aria-hidden="true"></i>
                </span>
                <div>
                    <p class="text-xs text-slate-300">Planifier une consultation</p>
                    <p class="text-xl font-extrabold tracking-wide">LUN – VEN</p>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-300 leading-relaxed">De 8h30 à 18h00, au cabinet ou à distance. En dehors de ces horaires, sur rendez-vous.</p>
        </div>
    </section>

    <!-- Recherche de solution, à cheval sur le Hero -->
    <section class="relative z-10 bg-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 -mt-28">
            <form id="need-finder" class="bg-white rounded-2xl shadow-xl ring-1 ring-slate-200/70 p-6 sm:p-7">
                <h2 class="text-lg font-bold text-navy-900">Trouvez la solution adaptée à votre besoin</h2>

                <div class="mt-5 grid gap-4 md:grid-cols-4">
                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 focus-within:border-gold-600 transition">
                        <i class="fa-regular fa-building w-4 text-slate-400" aria-hidden="true"></i>
                        <span class="flex-1 min-w-0">
                            <span class="block text-xs font-semibold text-navy-900">Vous êtes</span>
                            <select name="profile" class="w-full border-0 bg-transparent py-0 pl-0 text-sm text-slate-500 focus:ring-0">
                                <option value="">Sélectionner</option>
                                <option>Une PME</option>
                                <option>Une startup</option>
                                <option>Une grande entreprise</option>
                                <option>Une ONG</option>
                                <option>Un porteur de projet</option>
                            </select>
                        </span>
                    </label>

                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 focus-within:border-gold-600 transition">
                        <i class="fa-regular fa-file-lines w-4 text-slate-400" aria-hidden="true"></i>
                        <span class="flex-1 min-w-0">
                            <span class="block text-xs font-semibold text-navy-900">Type de besoin</span>
                            <select name="need" class="w-full border-0 bg-transparent py-0 pl-0 text-sm text-slate-500 focus:ring-0">
                                <option value="">Sélectionner</option>
                                @foreach ($services as $service)
                                    <option value="{{ $service['key'] }}">{{ $service['label'] }}</option>
                                @endforeach
                            </select>
                        </span>
                    </label>

                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 focus-within:border-gold-600 transition">
                        <i class="fa-solid fa-industry w-4 text-slate-400" aria-hidden="true"></i>
                        <span class="flex-1 min-w-0">
                            <span class="block text-xs font-semibold text-navy-900">Secteur d'activité</span>
                            <select name="sector" class="w-full border-0 bg-transparent py-0 pl-0 text-sm text-slate-500 focus:ring-0">
                                <option value="">Sélectionner</option>
                                <option>Commerce et distribution</option>
                                <option>Industrie</option>
                                <option>Services</option>
                                <option>BTP et immobilier</option>
                                <option>Agriculture et agro-industrie</option>
                                <option>Transport et logistique</option>
                                <option>Technologies</option>
                                <option>Autre</option>
                            </select>
                        </span>
                    </label>

                    <button type="submit" class="inline-flex justify-center items-center gap-2 rounded-xl bg-navy-900 hover:bg-navy-800 px-5 py-3 text-sm font-semibold text-white transition focus:outline-none focus:ring-4 focus:ring-navy-900/20">
                        Rechercher
                        <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- =================================================================
         BANDEAU DES ANNONCES (géré depuis l'espace collaborateur > Annonces)
         Entre le Hero et « À propos » ; défile en continu, s'arrête au survol ou au clavier.
    ================================================================== -->
    @if ($announcements->isNotEmpty())
        <section aria-label="Annonces" class="bg-white pt-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="announcement-ticker flex items-stretch rounded-2xl overflow-hidden bg-navy-900 text-white shadow-lg shadow-navy-900/10">
                    <p class="shrink-0 flex items-center gap-2 bg-gold-500 px-4 py-3 text-xs font-bold uppercase tracking-wider text-navy-950">
                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Annonces</span>
                    </p>
                    <div class="announcement-viewport flex-1 overflow-hidden">
                        <div class="announcement-track flex w-max" style="--announcement-duration: {{ max(20, $announcements->count() * 10) }}s">
                            @foreach ([false, true] as $isCopy)
                                <ul @class(['flex shrink-0 min-w-screen items-center', 'announcement-copy' => $isCopy]) @if ($isCopy) aria-hidden="true" @endif>
                                    @foreach ($announcements as $announcement)
                                        <li class="flex items-center gap-2 px-6 py-3 text-sm whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 shrink-0 rounded-full bg-gold-500" aria-hidden="true"></span>
                                            @if ($announcement->link_url)
                                                <a href="{{ $announcement->link_url }}" target="_blank" rel="noopener" class="hover:text-gold-500 transition" @if ($isCopy) tabindex="-1" @endif>
                                                    <span class="font-semibold">{{ $announcement->title }}</span>
                                                    @if ($announcement->content)<span class="text-white/70"> — {{ $announcement->content }}</span>@endif
                                                </a>
                                            @else
                                                <span class="font-semibold">{{ $announcement->title }}</span>
                                                @if ($announcement->content)<span class="text-white/70"> — {{ $announcement->content }}</span>@endif
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- =================================================================
         3. À PROPOS DU CABINET
    ================================================================== -->
    <section id="a-propos" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="relative" data-reveal>
                    <div class="rounded-2xl overflow-hidden shadow-lg">
                        <img src="https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=900&q=80" 
                             alt="Analyse financière et audit" 
                             class="w-full h-96 object-cover">
                    </div>
                    <div class="bg-navy-900 text-white p-6 rounded-2xl shadow-xl -mt-12 mx-6 relative z-10 border border-slate-800">
                        <p class="text-gold-500 font-bold text-sm uppercase tracking-wider mb-1">Notre Engagement</p>
                        <p class="text-base font-medium text-slate-200">
                            « Transformer vos obligations comptables et fiscales en véritables leviers de décision stratégique. »
                        </p>
                    </div>
                </div>

                <div class="space-y-6" data-reveal style="--reveal-delay: 150ms">
                    <span class="text-gold-600 font-bold text-sm uppercase tracking-wider">À propos du cabinet</span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-900 leading-tight">
                        Un partenaire de confiance structuré autour de vos enjeux métiers
                    </h2>
                    <p class="text-slate-600 leading-relaxed">
                        Nous offrons des produits et services adaptés aux entreprises des secteurs du commerce, de l'industrie, du BTP et de l'agriculture.
                        Des solutions conformes aux normes OHADA, IFRS…
                    </p>
                    <p class="text-slate-600 leading-relaxed">
                        Notre force réside dans une organisation rigoureuse par domaines d'expertise, garantissant que chaque dossier soit traité par un spécialiste dédié.
                    </p>

                    <ul class="space-y-3 pt-2">
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-gold-500/15 text-gold-600 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                            </span>
                            <span class="text-slate-700 font-medium">Interlocuteur unique et suivi transparent de chaque mission</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-gold-500/15 text-gold-600 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                            </span>
                            <span class="text-slate-700 font-medium">Respect strict des échéances légales, sociales et fiscales</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-gold-500/15 text-gold-600 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                            </span>
                            <span class="text-slate-700 font-medium">Confidentialité absolue et traçabilité numérique de vos données</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section> 

    <!-- =================================================================
         4. BANDEAU DÉFILANT : SECTEURS, NORMES ET FORMES D'ENTREPRISE
         La liste est présente deux fois à la suite pour un défilement continu sans saut.
    ================================================================== -->
    <section aria-label="Secteurs, normes et formes d'entreprise accompagnés" class="bg-white border-y border-slate-200/70">
        <div class="marquee flex items-stretch">
            <p class="shrink-0 hidden sm:flex items-center gap-2 bg-navy-900 px-5 py-4 text-xs font-bold uppercase tracking-wider text-gold-500">
                <i class="fa-solid fa-handshake" aria-hidden="true"></i>
                Nous accompagnons
            </p>
            <div class="marquee-viewport flex-1 overflow-hidden">
                <div class="marquee-track flex w-max">
                    @foreach ([false, true] as $isCopy)
                        <ul @class(['flex shrink-0 min-w-screen items-center', 'marquee-copy' => $isCopy]) @if ($isCopy) aria-hidden="true" @endif>
                            @foreach ($highlights as [$icon, $highlight])
                                <li class="flex items-center gap-2.5 px-6 py-4 text-sm font-semibold text-navy-900 whitespace-nowrap">
                                    <i class="{{ $icon }} text-gold-600" aria-hidden="true"></i>
                                    {{ $highlight }}
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- =================================================================
         5. NOS SERVICES : un onglet par domaine, le détail de l'offre à droite
         (sous la liste des domaines sur mobile).
    ================================================================== -->
    <section id="services" class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-14 space-y-4" data-reveal>
                <span class="text-gold-600 font-bold text-sm uppercase tracking-wider">Nos Services</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-900">
                    Six domaines d'expertise au service de votre entreprise
                </h2>
                <p class="text-slate-600">
                    Choisissez un domaine pour découvrir le détail de nos offres.
                </p>
            </div>

            <div class="grid lg:grid-cols-12 gap-6 lg:gap-8" data-reveal style="--reveal-delay: 100ms">
                <div role="tablist" aria-label="Nos domaines d'expertise" class="lg:col-span-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                    @foreach ($services as $service)
                        <button type="button" role="tab"
                            id="service-tab-{{ $service['key'] }}"
                            aria-controls="service-panel-{{ $service['key'] }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            tabindex="{{ $loop->first ? '0' : '-1' }}"
                            data-service-tab="{{ $service['key'] }}"
                            class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-left transition hover:border-gold-500/60 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-gold-500/30 aria-selected:border-navy-900 aria-selected:bg-navy-900 aria-selected:shadow-lg aria-selected:shadow-navy-900/15">
                            <span class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center bg-navy-900/5 text-navy-900 transition group-hover:scale-110 group-aria-selected:bg-white/10 group-aria-selected:text-gold-500">
                                <i class="{{ $service['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0 text-sm font-bold leading-snug text-navy-900 group-aria-selected:text-white">{{ $service['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="lg:col-span-8">
                    @foreach ($services as $service)
                        <div role="tabpanel" tabindex="0"
                            id="service-panel-{{ $service['key'] }}"
                            aria-labelledby="service-tab-{{ $service['key'] }}"
                            data-service-panel="{{ $service['key'] }}"
                            @if (! $loop->first) hidden @endif
                            class="relative h-full overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-8 sm:p-10 shadow-sm focus:outline-none">
                            <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-gold-500/10 blur-2xl" aria-hidden="true"></div>

                            <div class="relative flex items-start gap-5">
                                <span class="w-14 h-14 shrink-0 rounded-2xl bg-navy-900 text-gold-500 flex items-center justify-center">
                                    <i class="{{ $service['icon'] }} text-xl" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <h3 class="text-2xl font-bold text-navy-900">{{ $service['title'] }}</h3>
                                    <p class="mt-2 text-slate-600 leading-relaxed">{{ $service['summary'] }}</p>
                                </div>
                            </div>

                            <ul class="relative mt-8 grid sm:grid-cols-2 gap-x-6 gap-y-4">
                                @foreach ($service['items'] as $item)
                                    <li class="flex items-start gap-3 text-sm text-slate-700 leading-relaxed">
                                        <span class="w-6 h-6 shrink-0 mt-0.5 rounded-full bg-gold-500/15 text-gold-600 flex items-center justify-center">
                                            <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i>
                                        </span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="relative mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <p class="text-sm text-slate-500">Un besoin dans ce domaine ? Parlons-en.</p>
                                <a href="#contact" data-contact-service="{{ $service['key'] }}"
                                    class="inline-flex justify-center items-center gap-2 px-5 py-3 rounded-xl bg-gold-600 hover:bg-gold-700 text-white font-semibold text-sm transition">
                                    Demander un devis
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Accompagnement sur mesure -->
            <div class="relative mt-10 overflow-hidden rounded-3xl bg-navy-900 p-8 sm:p-10 text-white flex flex-col md:flex-row md:items-center md:justify-between gap-6" data-reveal>
                <div class="absolute -right-8 -bottom-8 w-40 h-40 bg-gold-500/15 rounded-full blur-2xl" aria-hidden="true"></div>
                <div class="relative space-y-3 max-w-2xl">
                    <span class="inline-block px-3 py-1 rounded-full bg-gold-500/20 text-gold-500 text-xs font-bold">Sur mesure</span>
                    <h3 class="text-2xl font-bold leading-snug">Besoin d'un accompagnement personnalisé ?</h3>
                    <p class="text-slate-300 text-sm leading-relaxed">
                        Nos associés analysent votre structure pour vous proposer une lettre de mission adaptée à votre taille et votre secteur.
                    </p>
                </div>
                <a href="#contact" class="relative shrink-0 inline-flex justify-center items-center gap-2 px-6 py-3.5 rounded-xl bg-gold-600 hover:bg-gold-700 text-white font-bold text-sm transition">
                    <span>Demander un devis</span>
                    <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- =================================================================
         6. COMMENT ÇA MARCHE ? (3 ÉTAPES CLAIRES)
    ================================================================== -->
    <section id="fonctionnement" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-16 space-y-3" data-reveal>
                <span class="text-gold-600 font-bold text-sm uppercase tracking-wider">Collaboration Fluide</span>
                <h2 class="text-3xl font-extrabold text-navy-900">Comment démarrer avec notre cabinet ?</h2>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <div class="relative p-6 rounded-2xl bg-slate-50 border border-slate-200/70" data-reveal>
                    <span class="text-5xl font-extrabold text-slate-200 absolute top-4 right-6">01</span>
                    <h3 class="text-lg font-bold text-navy-900 mb-2 relative z-10">Diagnostic & Ouverture</h3>
                    <p class="text-sm text-slate-600 leading-relaxed relative z-10">
                        Nous analysons vos besoins lors d'un premier entretien et créons votre espace client sécurisé avec votre interlocuteur dédié.
                    </p>
                </div>

                <div class="relative p-6 rounded-2xl bg-slate-50 border border-slate-200/70" data-reveal style="--reveal-delay: 150ms">
                    <span class="text-5xl font-extrabold text-slate-200 absolute top-4 right-6">02</span>
                    <h3 class="text-lg font-bold text-navy-900 mb-2 relative z-10">Transmission Simplifiée</h3>
                    <p class="text-sm text-slate-600 leading-relaxed relative z-10">
                        Vous transmettez vos pièces comptables et justificatifs via le portail client.
                    </p>
                </div>

                <div class="relative p-6 rounded-2xl bg-slate-50 border border-slate-200/70" data-reveal style="--reveal-delay: 300ms">
                    <span class="text-5xl font-extrabold text-slate-200 absolute top-4 right-6">03</span>
                    <h3 class="text-lg font-bold text-navy-900 mb-2 relative z-10">Traitements & Livrables</h3>
                    <p class="text-sm text-slate-600 leading-relaxed relative z-10">
                        Notre équipe contrôle et valide vos travaux, puis les publie directement dans votre coffre-fort numérique.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- =================================================================
         7. SECTION CONTACT & PRISE DE RENDEZ-VOUS
    ================================================================== -->
    <section id="contact" class="py-20 bg-slate-50 border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200/70 overflow-hidden grid lg:grid-cols-12" data-reveal>
                
                <!-- Infos de contact -->
                <div class="lg:col-span-5 bg-navy-900 text-white p-8 sm:p-12 flex flex-col justify-between">
                    <div class="space-y-6">
                        <h2 class="text-3xl font-extrabold">Échangeons sur vos projets</h2>
                        <p class="text-slate-300 text-sm leading-relaxed">
                            Une question sur votre comptabilité, votre fiscalité ou l'ouverture d'un dossier ? Notre équipe vous répond sous 24 heures ouvrées.
                        </p>

                        <div class="space-y-4 pt-4 text-sm">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white/10 text-gold-500 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                </span>
                                <span>Cocody Angré les Oscars — Abidjan, Côte d'Ivoire</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white/10 text-gold-500 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                </span>
                                <a href="tel:+2250757000043" class="hover:text-gold-500 transition">(+225) 07 57 00 00 43</a>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white/10 text-gold-500 flex items-center justify-center shrink-0">
                                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                                </span>
                                <a href="mailto:infos@oragonconsulting-ci.com" class="hover:text-gold-500 transition">infos@oragonconsulting-ci.com</a>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white/10 text-gold-500 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-globe" aria-hidden="true"></i>
                                </span>
                                <a href="https://www.oragonconsulting-ci.com" target="_blank" rel="noopener" class="hover:text-gold-500 transition">www.oragonconsulting-ci.com</a>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white/10 text-gold-500 flex items-center justify-center shrink-0">
                                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                </span>
                                <span>Du lundi au vendredi, de 8h30 à 18h00<br>Le samedi, de 9h00 à 12h30</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-8 mt-8 border-t border-slate-800">
                        <a href="https://wa.me/message/353K7FVN7EMQA1" target="_blank" rel="noopener" class="w-full inline-flex justify-center items-center gap-2 px-5 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition">
                            <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i>
                            <span>Discuter directement sur WhatsApp</span>
                        </a>
                    </div>
                </div>

                <!-- Formulaire de contact -->
                <div class="lg:col-span-7 p-8 sm:p-12">
                    <h3 class="text-xl font-bold text-navy-900 mb-6">Envoyez-nous un message</h3>
                    
                    @if (session('contact_success'))
                        <div role="status" class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                            {{ session('contact_success') }}
                        </div>
                    @endif

                    @if (session('contact_error'))
                        <div role="alert" class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                            {{ session('contact_error') }}
                        </div>
                    @endif

                    @php
                        $contactErrors = $errors->contact;
                        $contactFieldClass = fn (string $field): string => 'w-full px-4 py-3 rounded-xl border text-sm focus:ring-2 focus:ring-navy-900 focus:border-navy-900 '
                            .($contactErrors->has($field) ? 'border-red-400' : 'border-slate-300');
                    @endphp

                    <form action="{{ route('contact.store') }}" method="POST" class="space-y-5" novalidate>
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-5">
                            <div>
                                <label for="contact-name" class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nom complet *</label>
                                <input type="text" id="contact-name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Ex: Kouassi Jean" class="{{ $contactFieldClass('name') }}">
                                @if ($contactErrors->has('name'))
                                    <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('name') }}</p>
                                @endif
                            </div>
                            <div>
                                <label for="contact-company" class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Entreprise</label>
                                <input type="text" id="contact-company" name="company" value="{{ old('company') }}" maxlength="150" placeholder="Nom de votre société" class="{{ $contactFieldClass('company') }}">
                                @if ($contactErrors->has('company'))
                                    <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('company') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-5">
                            <div>
                                <label for="contact-email" class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Email *</label>
                                <input type="email" id="contact-email" name="email" value="{{ old('email') }}" required maxlength="150" placeholder="nom@entreprise.ci" class="{{ $contactFieldClass('email') }}">
                                @if ($contactErrors->has('email'))
                                    <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('email') }}</p>
                                @endif
                            </div>
                            <div>
                                <label for="contact-phone" class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Téléphone *</label>
                                <input type="tel" id="contact-phone" name="phone" value="{{ old('phone') }}" required maxlength="30" placeholder="+225 07..." class="{{ $contactFieldClass('phone') }}">
                                @if ($contactErrors->has('phone'))
                                    <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('phone') }}</p>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="contact-service" class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Domaine concerné</label>
                            <select id="contact-service" name="service" class="{{ $contactFieldClass('service') }} bg-white">
                                @foreach ($services as $service)
                                    <option value="{{ $service['key'] }}" @selected(old('service') === $service['key'])>{{ $service['label'] }}</option>
                                @endforeach
                            </select>
                            @if ($contactErrors->has('service'))
                                <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('service') }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="contact-message" class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Votre besoin *</label>
                            <textarea id="contact-message" name="message" rows="3" required maxlength="3000" placeholder="Décrivez brièvement votre demande..." class="{{ $contactFieldClass('message') }}">{{ old('message') }}</textarea>
                            @if ($contactErrors->has('message'))
                                <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('message') }}</p>
                            @endif
                        </div>

                        {{-- Case « Je ne suis pas un robot » (Google reCAPTCHA v2) --}}
                        <div>
                            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
                            @if ($contactErrors->has('g-recaptcha-response'))
                                <p class="mt-1.5 text-xs text-red-600">{{ $contactErrors->first('g-recaptcha-response') }}</p>
                            @endif
                        </div>

                        <button type="submit" class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white font-bold text-sm shadow-md transition">
                            Envoyer ma demande
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </section>

    <!-- =================================================================
         8. FOOTER
    ================================================================== -->
    <footer class="bg-navy-950 text-slate-400 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <img src="{{ asset('logo.png') }}" alt="Oragon Consulting" class="h-14 w-auto object-contain bg-white/95 p-1.5 rounded-lg self-start">

                <nav class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <a href="#a-propos" class="hover:text-white transition">Le Cabinet</a>
                    <a href="#services" class="hover:text-white transition">Nos Services</a>
                    <a href="#fonctionnement" class="hover:text-white transition">Notre Approche</a>
                    <a href="#contact" class="hover:text-white transition">Contact</a>
                </nav>
            </div>

            <div class="pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-500">
                <p>© {{ date('Y') }} {{ config('app.name', 'Cabinet Conseil') }}. Tous droits réservés.</p>
                <div class="flex gap-6">
                    <a href="#" class="hover:text-slate-300">Mentions légales</a>
                    <a href="#" class="hover:text-slate-300">Politique de confidentialité</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- =================================================================
         FICHE D'ANNONCE FLOTTANTE : fixée en bas à droite pendant le défilement de la page.
         Affichée par le script ci-dessous (masquée si le visiteur l'a fermée pendant sa visite).
    ================================================================== -->
    @if ($announcements->isNotEmpty())
        <aside id="announcement-popup" aria-label="Annonce" data-announcements-key="{{ $announcements->pluck('id')->join(',') }}"
            class="hidden fixed bottom-4 left-4 right-4 sm:left-auto sm:w-96 z-40 rounded-2xl bg-navy-900 text-white shadow-2xl shadow-navy-950/30 ring-1 ring-white/10">
            <button type="button" data-announcement-close aria-label="Fermer l'annonce"
                class="absolute top-3 right-3 w-7 h-7 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition focus:outline-none focus:ring-2 focus:ring-gold-500">
                <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
            </button>

            @foreach ($announcements as $announcement)
                <div data-announcement-slide @class(['flex gap-4 p-5 pr-12', 'hidden' => ! $loop->first])>
                    <span class="w-10 h-10 shrink-0 flex items-center justify-center rounded-full bg-gold-500 text-navy-950">
                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold leading-snug">{{ $announcement->title }}</p>
                        @if ($announcement->content)
                            <p class="mt-1 text-sm text-white/75 leading-relaxed">{{ $announcement->content }}</p>
                        @endif
                        @if ($announcement->link_url)
                            <a href="{{ $announcement->link_url }}" target="_blank" rel="noopener"
                                class="mt-2 inline-flex items-center gap-1.5 text-sm font-semibold text-gold-500 hover:text-gold-600 transition">
                                En savoir plus <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach

            @if ($announcements->count() > 1)
                <div class="flex justify-center gap-1.5 pb-4">
                    @foreach ($announcements as $announcement)
                        <button type="button" data-announcement-dot aria-label="Annonce {{ $loop->iteration }} sur {{ $loop->count }}"
                            class="w-2 h-2 rounded-full bg-white/30 transition"></button>
                    @endforeach
                </div>
            @endif
        </aside>
    @endif

    <!-- Script Menu Mobile -->
    <script>
        document.getElementById('mobile-menu-btn').addEventListener('click', function () {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });

        // Recherche de solution : préremplit le formulaire de contact puis y fait défiler la page.
        document.getElementById('need-finder').addEventListener('submit', function (event) {
            event.preventDefault();

            const finder = event.target.elements;
            const contactService = document.querySelector('#contact select[name="service"]');
            const contactMessage = document.querySelector('#contact textarea[name="message"]');
            const selectedText = (select) => select.value === '' ? null : select.options[select.selectedIndex].text;

            if (finder.need.value !== '') {
                contactService.value = finder.need.value;
            }

            const details = [
                selectedText(finder.profile) && 'Je suis : ' + selectedText(finder.profile).toLowerCase(),
                selectedText(finder.sector) && "Secteur d'activité : " + selectedText(finder.sector).toLowerCase(),
                selectedText(finder.need) && 'Besoin : ' + selectedText(finder.need).toLowerCase(),
            ].filter(Boolean);

            if (details.length > 0 && contactMessage.value.trim() === '') {
                contactMessage.value = details.join('\n') + '\n\n';
            }

            document.getElementById('contact').scrollIntoView({ behavior: 'smooth' });
        });

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Nos services : un onglet par domaine (clic ou flèches du clavier), son détail s'affiche à côté.
        (function () {
            const tabs = Array.from(document.querySelectorAll('[data-service-tab]'));
            const panels = document.querySelectorAll('[data-service-panel]');

            const select = (tab, moveFocus = false) => {
                tabs.forEach((other) => {
                    const isSelected = other === tab;
                    other.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                    other.tabIndex = isSelected ? 0 : -1;
                });

                panels.forEach((panel) => {
                    const isSelected = panel.dataset.servicePanel === tab.dataset.serviceTab;
                    panel.hidden = ! isSelected;
                    panel.classList.toggle('panel-in', isSelected && ! prefersReducedMotion);
                });

                if (moveFocus) {
                    tab.focus();
                }
            };

            tabs.forEach((tab, index) => {
                tab.addEventListener('click', () => select(tab));
                tab.addEventListener('keydown', (event) => {
                    const moves = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };

                    if (event.key in moves) {
                        event.preventDefault();
                        select(tabs[(index + moves[event.key] + tabs.length) % tabs.length], true);
                    } else if (event.key === 'Home' || event.key === 'End') {
                        event.preventDefault();
                        select(tabs[event.key === 'Home' ? 0 : tabs.length - 1], true);
                    }
                });
            });
        })();

        // « Demander un devis » d'un domaine : présélectionne ce domaine dans le formulaire de contact.
        document.querySelectorAll('[data-contact-service]').forEach((link) => {
            link.addEventListener('click', () => {
                document.querySelector('#contact select[name="service"]').value = link.dataset.contactService;
            });
        });

        // Titre du Hero : le mot mis en avant change toutes les 2,5 secondes.
        (function () {
            const word = document.querySelector('[data-rotating-words]');

            if (! word || prefersReducedMotion) {
                return;
            }

            const words = JSON.parse(word.dataset.rotatingWords);
            let current = 0;

            setInterval(() => {
                word.classList.add('opacity-0', 'translate-y-2');

                setTimeout(() => {
                    current = (current + 1) % words.length;
                    word.textContent = words[current];
                    word.classList.remove('opacity-0', 'translate-y-2');
                }, 300);
            }, 2500);
        })();

        // Apparition au défilement : chaque bloc marqué data-reveal apparaît une fois, en entrant dans l'écran.
        (function () {
            if (! document.documentElement.classList.contains('reveal-ready')) {
                return;
            }

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

            document.querySelectorAll('[data-reveal]').forEach((element) => observer.observe(element));
        })();

        // Fiche d'annonce flottante : apparaît peu après l'arrivée, passe d'une annonce à l'autre toutes les 7 secondes
        // (sauf au survol), et reste fermée pour la visite une fois fermée. De nouvelles annonces la font réapparaître.
        (function () {
            const popup = document.getElementById('announcement-popup');

            if (! popup) {
                return;
            }

            const storageKey = 'oragon-announcement-closed';
            const announcementsKey = popup.dataset.announcementsKey;

            try {
                if (sessionStorage.getItem(storageKey) === announcementsKey) {
                    return;
                }
            } catch (error) {
                // Stockage indisponible (navigation privée stricte) : la fiche s'affiche simplement.
            }

            const slides = popup.querySelectorAll('[data-announcement-slide]');
            const dots = popup.querySelectorAll('[data-announcement-dot]');
            let current = 0;
            let paused = false;

            const show = (index) => {
                current = index;
                slides.forEach((slide, i) => slide.classList.toggle('hidden', i !== index));
                dots.forEach((dot, i) => {
                    dot.classList.toggle('bg-gold-500', i === index);
                    dot.classList.toggle('bg-white/30', i !== index);
                    dot.setAttribute('aria-current', i === index ? 'true' : 'false');
                });
            };

            dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
            popup.addEventListener('mouseenter', () => paused = true);
            popup.addEventListener('mouseleave', () => paused = false);

            if (slides.length > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                setInterval(() => {
                    if (! paused) {
                        show((current + 1) % slides.length);
                    }
                }, 7000);
            }

            popup.querySelector('[data-announcement-close]').addEventListener('click', () => {
                popup.classList.add('hidden');

                try {
                    sessionStorage.setItem(storageKey, announcementsKey);
                } catch (error) {
                    // Stockage indisponible : la fiche réapparaîtra au prochain chargement.
                }
            });

            show(0);
            setTimeout(() => {
                popup.classList.remove('hidden');
                popup.classList.add('announcement-popup-in');
            }, 800);
        })();
    </script>
</body>
</html>