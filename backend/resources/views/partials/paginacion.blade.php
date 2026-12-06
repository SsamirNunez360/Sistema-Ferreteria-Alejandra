{{-- Paginación accesible de la tienda y el panel. Uso: $registros->links('partials.paginacion') --}}
@if ($paginator->hasPages())
    <nav aria-label="Paginación">
        <ul class="paginacion">
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true">‹ Anterior</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Anterior</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span aria-disabled="true">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $pagina => $url)
                        <li>
                            @if ($pagina == $paginator->currentPage())
                                <span aria-current="page">{{ $pagina }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Página {{ $pagina }}">{{ $pagina }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente ›</a>
                @else
                    <span aria-disabled="true">Siguiente ›</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
