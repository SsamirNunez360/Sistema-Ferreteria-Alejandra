{{-- Ícono de línea de una categoría según su slug; si no se conoce, una caja. Uso: @include('tienda._icono', ['slug' => $categoria->slug]) --}}
<svg class="icono" viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($slug ?? '')
        @case('herramientas')
            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9z"/>
            @break
        @case('construccion')
            <rect x="3" y="5" width="18" height="5" rx="1"/><rect x="3" y="14" width="8" height="5" rx="1"/><rect x="13" y="14" width="8" height="5" rx="1"/>
            @break
        @case('electrico')
            <path d="M13 2L4 14h7l-1 8 9-12h-7z"/>
            @break
        @case('plomeria')
            <path d="M4 9h9a3 3 0 0 1 3 3v2"/><path d="M4 6v6"/><path d="M16 17c0 1.7-1.3 3-2 3s-2-1.3-2-3 2-3 2-3 2 1.3 2 3z"/>
            @break
        @case('pinturas')
            <rect x="3" y="3" width="15" height="6" rx="1"/><path d="M18 6h2v5h-8v3"/><rect x="10" y="14" width="4" height="7" rx="1"/>
            @break
        @case('agro-y-campo')
            <path d="M5 21c0-9 5-15 15-16-1 10-7 15-15 16z"/><path d="M5 21l8-8"/>
            @break
        @case('ferreteria-general')
            <path d="M8 3h8l-1 4H9z"/><path d="M10 7v12l2 2 2-2V7"/><path d="M10 11h4M10 15h4"/>
            @break
        @case('seguridad')
            <path d="M4 15a8 8 0 0 1 16 0"/><path d="M2 15h20v2H2z"/><path d="M12 7v4M9 8l1 3M15 8l-1 3"/>
            @break
        @default
            <path d="M3 7l9-4 9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>
    @endswitch
</svg>
