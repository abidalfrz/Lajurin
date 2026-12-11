@props(['name'])
<svg {{ $attributes->class(['icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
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
        @case('stock-in') <path d="M17 7 7 17m0 0h8m-8 0V9"/> @break
        @case('stock-out') <path d="M7 17 17 7m0 0H9m8 0v8"/> @break
        @case('reverse') <path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5"/> @break
        @case('adjust') <path d="M21 6h-7m-4 0H3m18 6h-9m-4 0H3m18 6h-5m-4 0H3M14 4v4M8 10v4m8 4v4"/> @break
        @case('edit') <path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/> @break
        @case('trash') <path d="M3 6h18m-2 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m-6 5v6m4-6v6"/> @break
        @case('shield-check') <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/> @break
        @case('alert-triangle') <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4m0 4h.01"/> @break
        @case('layers') <path d="m12 3 9 4.5-9 4.5-9-4.5Z"/><path d="m3 12 9 4.5 9-4.5M3 16.5 12 21l9-4.5"/> @break
        @case('target') <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('download') <path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/> @break
        @case('chevron-left') <path d="m15 18-6-6 6-6"/> @break
        @case('hash') <path d="M4 9h16M4 15h16M10 3 8 21m8-18-2 18"/> @break
        @case('history') <path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l3 2"/> @break
        @case('archive') <rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8m-9 4h4"/> @break
    @endswitch
</svg>
