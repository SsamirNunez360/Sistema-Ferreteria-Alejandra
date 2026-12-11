@extends('layouts.sitio')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Portada: banner, categorías, pestañas de productos y beneficios (cada uno es un módulo real). --}}
@section('contenido')
    <div class="contenedor">
        <section class="banner" aria-labelledby="titulo-banner">
            <div class="banner__texto">
                <p class="banner__etiqueta">{{ config('tienda.direccion') }}</p>
                <h1 id="titulo-banner" class="banner__titulo">{{ config('tienda.lema') }}</h1>
                <p class="banner__descripcion">
                    @if ($totalProductos > 0)
                        Vea el precio y la existencia en tienda de {{ $totalProductos }} productos antes de viajar.
                    @else
                        Herramientas, construcción, eléctrico, plomería, pinturas e insumos para el campo.
                    @endif
                </p>
                <div class="banner__acciones">
                    <a class="btn btn--acento" href="{{ route('tienda.catalogo') }}">Ver productos</a>
                    @if (config('tienda.whatsapp'))
                        <a class="btn btn--borde-claro banner__whatsapp" href="https://wa.me/{{ config('tienda.whatsapp') }}" target="_blank" rel="noopener">Cotizar por WhatsApp</a>
                    @endif
                </div>
            </div>
            @if ($destacados->count() === 3)
                <div class="banner__fotos" aria-hidden="true">
                    @foreach ($destacados as $d)
                        <img src="{{ $d->fotoUrl() }}" alt="" width="240" height="180">
                    @endforeach
                </div>
            @endif
        </section>

        @if ($categorias->where('productos_count', '>', 0)->isNotEmpty())
            <section class="seccion categorias-portada" aria-labelledby="titulo-categorias">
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
            </section>
        @endif

        <section class="seccion seccion--sin-arriba" aria-label="Productos" data-pestanas>
            <div class="pestanas-barra">
            <div class="pestanas" role="tablist">
                @foreach ($pestanas as $clave => [$titulo, $lista])
                    @continue($lista->isEmpty())
                    <button type="button" role="tab" id="pestana-{{ $clave }}" aria-controls="panel-{{ $clave }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}" @unless ($loop->first) tabindex="-1" @endunless>{{ $titulo }}</button>
                @endforeach
            </div>
            <a class="btn pestanas-barra__catalogo" href="{{ route('tienda.catalogo') }}">
                Ver todo el catálogo <span aria-hidden="true">→</span>
            </a>
            </div>
            @foreach ($pestanas as $clave => [$titulo, $lista])
                @continue($lista->isEmpty())
                <div class="rejilla" role="tabpanel" id="panel-{{ $clave }}" aria-labelledby="pestana-{{ $clave }}" @unless ($loop->first) hidden @endunless>
                    @foreach ($lista as $producto)
                        @include('tienda._tarjeta')
                    @endforeach
                </div>
            @endforeach
        </section>

        <section class="seccion seccion--sin-arriba" aria-labelledby="titulo-beneficios">
            <h2 id="titulo-beneficios" class="sr-only">Por qué comprar con nosotros</h2>
            <div class="beneficios">
                @foreach ([
                    ['reloj', 'Existencia al momento', 'Lo que ve es lo que hay en tienda: cada venta la descuenta al instante.'],
                    ['bolsa', 'Aparte y retire', 'Pida en línea y pase a recoger; apartamos los productos para usted.'],
                    ['lista', 'Cotice su obra', 'Pida una cotización con todos los materiales que necesita.'],
                    ['tarjeta', 'Crédito para clientes', 'Clientes frecuentes compran al crédito y abonan a su cuenta.'],
                ] as [$icono, $titulo, $texto])
                    <article class="beneficio">
                        <span class="beneficio__icono">@include('tienda._beneficio-icono')</span>
                        <div>
                            <h3>{{ $titulo }}</h3>
                            <p>{{ $texto }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/tienda.js') }}" defer></script>
@endpush
