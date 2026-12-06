@extends('layouts.sitio')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Portada: buscador, categorías, beneficios y productos recientes con existencia en tiempo real. --}}
@section('contenido')
    <section class="portada">
        <div class="contenedor portada__contenido">
            <h1 class="portada__titulo">{{ config('tienda.nombre') }}</h1>
            <p class="portada__lema">{{ config('tienda.lema') }}</p>
            <p class="portada__texto">
                @if ($totalProductos > 0)
                    Vea el precio y la cantidad disponible en tienda de {{ $totalProductos }} productos antes de viajar.
                @else
                    Herramientas, materiales de construcción, eléctrico, plomería e insumos para el campo.
                @endif
            </p>
            @include('tienda._buscador', ['id' => 'buscar-portada'])
        </div>
    </section>

    @if ($categorias->where('productos_count', '>', 0)->isNotEmpty())
        <section class="seccion" aria-labelledby="titulo-categorias">
            <div class="contenedor">
                <h2 id="titulo-categorias" class="titulo-seccion">Compre por categoría</h2>
                <ul class="categorias">
                    @foreach ($categorias->where('productos_count', '>', 0) as $categoria)
                        <li>
                            <a class="categoria" href="{{ route('tienda.catalogo', ['categoria' => $categoria->slug]) }}">
                                <span class="categoria__icono">@include('tienda._icono', ['slug' => $categoria->slug])</span>
                                <span class="categoria__nombre">{{ $categoria->nombre }}</span>
                                <span class="categoria__total">{{ $categoria->productos_count }} {{ $categoria->productos_count == 1 ? 'producto' : 'productos' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($recientes->isNotEmpty())
        <section class="seccion seccion--gris" aria-labelledby="titulo-recientes">
            <div class="contenedor">
                <div class="encabezado-seccion">
                    <h2 id="titulo-recientes" class="titulo-seccion">Recién agregados</h2>
                    <a href="{{ route('tienda.catalogo', ['orden' => 'nuevos']) }}">Ver todo el catálogo →</a>
                </div>
                <div class="rejilla">
                    @foreach ($recientes as $producto)
                        @include('tienda._tarjeta')
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Cada beneficio corresponde a un módulo real del sistema. --}}
    <section class="seccion" aria-labelledby="titulo-beneficios">
        <div class="contenedor">
            <h2 id="titulo-beneficios" class="titulo-seccion">Por qué comprar con nosotros</h2>
            <div class="beneficios">
                <article class="beneficio">
                    <h3>Existencia al momento</h3>
                    <p>La cantidad que ve es la que hay en tienda: cada venta la descuenta al instante.</p>
                </article>
                <article class="beneficio">
                    <h3>Aparte y retire</h3>
                    <p>Pida en línea y pase a recoger; apartamos los productos para usted.</p>
                </article>
                <article class="beneficio">
                    <h3>Cotice su obra</h3>
                    <p>Pida una cotización con todos los materiales que necesita.</p>
                </article>
                <article class="beneficio">
                    <h3>Crédito para clientes</h3>
                    <p>Clientes frecuentes pueden comprar al crédito y abonar a su cuenta.</p>
                </article>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/tienda.js') }}" defer></script>
@endpush
