@props(['name'])
<svg {{ $attributes->class(['icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('dashboard') <rect x="3.5" y="3.5" width="7" height="7" rx="1.2"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.2"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.2"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.2"/> @break
        @case('box') <path d="m4 7 8-4 8 4v10l-8 4-8-4z M4 7l8 4 8-4m-8 4v10m-4-16 8 4"/> @break
        @case('tag') <path d="M4 4h8.5l7 7a2 2 0 0 1 0 2.8l-5.7 5.7a2 2 0 0 1-2.8 0l-7-7z"/><circle cx="8.5" cy="8.5" r="1"/> @break
        @case('movement') <path d="M4 8h15m-4-4 4 4-4 4m5 4H5m4-4-4 4 4 4"/> @break
        @case('report') <path d="M5 20h15M7 17v-4m5 4V9m5 8V5"/> @break
        @case('users') <circle cx="9" cy="8" r="3"/><path d="M3 19v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2m1-14a3 3 0 0 1 0 6m1 2a4 4 0 0 1 4 4v2"/> @break
        @case('count') <rect x="5" y="5" width="14" height="16" rx="2"/><path d="M9 5V3h6v2m-6 9 2 2 4-5"/> @break
        @case('logout') <path d="M10 4H5v16h5m1-8h10m-4-4 4 4-4 4"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 4.5 4.5"/> @break
        @case('calendar') <rect x="4" y="5.5" width="16" height="15" rx="2"/><path d="M8 3.5v4m8-4v4m-12 3h16"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('arrow') <path d="M5 12h14m-6-6 6 6-6 6"/> @break
        @case('low') <path d="M3.5 7.5 9 12l4-3 7 7m-5.5 0H20v-5.5"/> @break
        @case('out') <path d="M4 5.5h16v4H4zm1.5 4v9h13v-9m-9 4h5"/> @break
        @case('warehouse') <path d="M3.5 20V9L12 4l8.5 5v11z M7 20v-8h10v8 M7 16h10"/> @break
        @case('eye') <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6z"/><circle cx="12" cy="12" r="2.5"/> @break
        @case('globe') <circle cx="12" cy="12" r="8"/><ellipse cx="12" cy="12" rx="3.6" ry="8"/><path d="M4 12h16"/> @break
    @endswitch
</svg>
