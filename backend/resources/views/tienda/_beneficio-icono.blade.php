{{-- Íconos de los beneficios de la portada. --}}
<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($icono)
        @case('reloj')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
        @case('bolsa')<path d="M5 8h14l-1 12H6z"/><path d="M9 8a3 3 0 0 1 6 0"/>@break
        @case('lista')<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>@break
        @default<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>
    @endswitch
</svg>
