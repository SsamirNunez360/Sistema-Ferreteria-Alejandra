@extends('layouts.sitio')

@section('titulo', $categoria?->nombre ?? 'Productos')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Catálogo: búsqueda, categoría, solo con existencia y orden; los criterios viajan en la URL. --}}
@section('contenido')
    <x-banda-titulo :titulo="$categoria?->nombre ?? 'Productos'"
        subtitulo="Precios en lempiras. La disponibilidad se actualiza sola mientras ve la página." />

    <div class="contenedor catalogo">
        <aside class="catalogo__lateral" aria-label="Categorías">
            <h2 class="catalogo__subtitulo">Categorías</h2>
            <ul class="catalogo__categorias">
                <li><a href="{{ route('tienda.catalogo', request()->except(['categoria', 'page'])) }}" @class(['activo' => ! $categoria])>Todas</a></li>
                @foreach ($categorias as $c)
                    <li>
                        <a href="{{ route('tienda.catalogo', array_merge(request()->except('page'), ['categoria' => $c->slug])) }}"
                           @class(['activo' => $categoria?->id === $c->id]) @if ($categoria?->id === $c->id) aria-current="page" @endif>
                            {{ $c->nombre }} <span>{{ $c->productos_count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>

        <div class="catalogo__principal">
            <form method="GET" action="{{ route('tienda.catalogo') }}" class="catalogo__filtros" role="search">
                @if ($categoria)
                    <input type="hidden" name="categoria" value="{{ $categoria->slug }}">
                @endif
                <div class="campo">
                    <label for="buscar">Buscar</label>
                    <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" maxlength="80" placeholder="Nombre, código o marca">
                </div>
                <div class="campo">
                    <label for="orden">Ordenar por</label>
                    <select id="orden" name="orden">
                        @foreach (\App\Http\Controllers\Web\Tienda\TiendaController::ORDENES as $valor => $orden)
                            <option value="{{ $valor }}" @selected(request('orden', 'nombre') === $valor)>{{ $orden[2] }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="casilla">
                    <input type="checkbox" name="disponibles" value="1" @checked(request()->boolean('disponibles'))>
                    Solo con existencia
                </label>
                <button type="submit" class="btn btn--primario">Aplicar</button>
            </form>

            <p class="catalogo__resumen" role="status">
                {{ $productos->total() }} {{ $productos->total() == 1 ? 'producto' : 'productos' }}
                @if (request('buscar')) para «{{ request('buscar') }}»@endif
                @if (request('buscar') || request()->boolean('disponibles'))
                    · <a href="{{ route('tienda.catalogo', $categoria ? ['categoria' => $categoria->slug] : []) }}">Quitar filtros</a>
                @endif
            </p>

            @if ($productos->isEmpty())
                <div class="vacio">
                    <p>No encontramos productos con esos criterios.</p>
                    @if (config('tienda.whatsapp'))
                        <p>¿Busca algo que no aparece? <a href="https://wa.me/{{ config('tienda.whatsapp') }}?text={{ rawurlencode('Hola, busco: '.request('buscar')) }}" target="_blank" rel="noopener">Pregúntenos por WhatsApp</a>.</p>
                    @endif
                </div>
            @else
                <div class="rejilla">
                    @foreach ($productos as $producto)
                        @include('tienda._tarjeta')
                    @endforeach
                </div>
                {{ $productos->links('partials.paginacion') }}
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/tienda.js') }}" defer></script>
@endpush
