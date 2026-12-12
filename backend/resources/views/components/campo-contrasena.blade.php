@props(['id', 'textoControl' => 'contraseña'])

<div class="campo__contrasena">
    <input id="{{ $id }}" name="{{ $id }}" type="password" {{ $attributes }}>
    <button type="button" class="contrasena__alternar" aria-controls="{{ $id }}"
        aria-label="Mostrar {{ $textoControl }}" title="Mostrar {{ $textoControl }}"
        data-alternar-contrasena="{{ $textoControl }}" hidden>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
            <circle cx="12" cy="12" r="2.5"/>
            <path class="contrasena__ojo-tachado" d="m3 3 18 18"/>
        </svg>
    </button>
</div>
