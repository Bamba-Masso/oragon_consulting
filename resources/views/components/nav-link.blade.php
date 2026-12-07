@props([
    'href' => '#',
    'active' => false,
    'icon',
])
@php
    /* Icônes Font Awesome du menu latéral. */
    $icons = [
        'home' => 'fa-solid fa-house',
        'folder' => 'fa-regular fa-folder',
        'task' => 'fa-regular fa-circle-check',
        'tasks' => 'fa-solid fa-list-check',
        'inbox' => 'fa-solid fa-inbox',
        'document' => 'fa-regular fa-file-lines',
        'alert' => 'fa-solid fa-triangle-exclamation',
        'building' => 'fa-regular fa-building',
        'contract' => 'fa-solid fa-file-signature',
        'users' => 'fa-solid fa-users',
        'shield' => 'fa-solid fa-shield-halved',
        'clock' => 'fa-regular fa-clock',
        'briefcase' => 'fa-solid fa-briefcase',
        'megaphone' => 'fa-solid fa-bullhorn',
    ];
@endphp
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    @class([
        'group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition',
        'bg-navy-900 text-white shadow-sm shadow-navy-900/10' => $active,
        'text-slate-600 hover:bg-slate-50 hover:text-navy-900' => ! $active,
    ])>
    <i @class([
        $icons[$icon],
        'fa-fw text-base shrink-0 transition',
        'text-gold-500' => $active,
        'text-slate-400 group-hover:text-gold-600' => ! $active,
    ]) aria-hidden="true"></i>
    <span class="truncate">{{ $slot }}</span>
</a>
