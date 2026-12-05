@props(['titulo', 'subtitulo' => null])

{{-- Banda gris acero con el título de la página (guía de estilo). --}}
<section class="banda">
    <div class="contenedor">
        <h1 class="banda__titulo">{{ $titulo }}</h1>
        @if ($subtitulo)
            <p class="banda__subtitulo">{{ $subtitulo }}</p>
        @endif
    </div>
</section>
