@extends('layouts.sitio')

@section('titulo', $producto->nombre)
@section('descripcion', $producto->nombre.' a L '.number_format((float) $producto->precio, 2).' en '.config('tienda.nombre').', '.config('tienda.direccion').'.')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Ficha del producto: la disponibilidad se consulta sola cada 15 s (GET /api/productos/{id}/disponible). --}}
@section('contenido')
    @php($unidad = mb_strtolower(\App\Models\Producto::UNIDADES[$producto->unidad]))
    <div class="contenedor">
        <nav class="migas" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('inicio') }}">Inicio</a></li>
                <li><a href="{{ route('tienda.catalogo') }}">Productos</a></li>
                <li><a href="{{ route('tienda.catalogo', ['categoria' => $producto->categoria->slug]) }}">{{ $producto->categoria->nombre }}</a></li>
                <li aria-current="page">{{ $producto->nombre }}</li>
            </ol>
        </nav>

        <article class="ficha">
            <div class="ficha__imagen">
                @if ($producto->fotoUrl())
                    <figure class="ficha__foto">
                        <img src="{{ $producto->fotoUrl() }}" alt="{{ $producto->nombre }}" width="560" height="420">
                        @if ($credito = \App\Support\FotosDemo::credito($producto))
                            <figcaption class="credito">
                                Foto ilustrativa: <a href="{{ $credito['pagina'] }}" target="_blank" rel="noopener">{{ $credito['autor'] }}</a>,
                                @if ($credito['licencia_url'])
                                    <a href="{{ $credito['licencia_url'] }}" target="_blank" rel="noopener license">{{ $credito['licencia'] }}</a>,
                                @else
                                    {{ $credito['licencia'] }},
                                @endif
                                Wikimedia Commons.
                            </figcaption>
                        @endif
                    </figure>
                @else
                    <span class="producto__sin-foto producto__sin-foto--grande">@include('tienda._icono', ['slug' => $producto->categoria->slug])</span>
                @endif
            </div>

            <div class="ficha__datos">
                <span class="producto__codigo">Código {{ $producto->codigo }}</span>
                <h1 class="ficha__nombre">{{ $producto->nombre }}</h1>

                <p class="ficha__precio">
                    <strong data-precio>@lempiras($producto->precio)</strong>
                    <span>por {{ $unidad }}, ISV incluido</span>
                </p>

                <div class="ficha__existencia" data-ficha>
                    <h2 class="sr-only">Disponibilidad</h2>
                    @include('tienda._disponibilidad', ['anunciar' => true])
                    <p class="ficha__actualizado" data-actualizado>Existencia en tienda a las {{ now()->format('g:i a') }} (se actualiza sola)</p>
                </div>

                @if ($producto->disponible() > 0)
                    {{-- Agregar al pedido: la existencia se verifica de nuevo y se aparta al enviar el pedido. --}}
                    <form method="POST" action="{{ route('tienda.carrito.agregar') }}" class="agregar">
                        @csrf
                        <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                        <div class="agregar__cantidad">
                            <label for="cantidad">Cantidad <small>({{ $unidad }})</small></label>
                            <input id="cantidad" name="cantidad" type="number" value="1" min="{{ $producto->admiteDecimales() ? '0.01' : '1' }}"
                                   step="{{ $producto->admiteDecimales() ? 'any' : '1' }}" max="{{ $producto->disponible() }}" inputmode="decimal" required>
                        </div>
                        <button type="submit" class="btn btn--primario">Agregar a mi pedido</button>
                    </form>
                    <p class="agregar__ayuda">Haga su pedido en línea y páguelo al recogerlo en la tienda.</p>
                @endif

                @if (config('tienda.whatsapp'))
                    @php($mensaje = "Hola, me interesa: {$producto->nombre} (código {$producto->codigo}). ¿Me lo pueden apartar?")
                    <a class="btn btn--borde btn--bloque" href="https://wa.me/{{ config('tienda.whatsapp') }}?text={{ rawurlencode($mensaje) }}" target="_blank" rel="noopener">
                        Consultar por WhatsApp
                    </a>
                @endif

                @if ($producto->descripcion)
                    <h2 class="ficha__subtitulo">Descripción</h2>
                    <p>{{ $producto->descripcion }}</p>
                @endif

                <dl class="ficha__detalles">
                    @if ($producto->marca)
                        <dt>Marca</dt><dd>{{ $producto->marca }}</dd>
                    @endif
                    <dt>Categoría</dt><dd>{{ $producto->categoria->nombre }}</dd>
                    <dt>Se vende por</dt><dd>{{ $unidad }}</dd>
                    @if ($producto->codigo_barras)
                        <dt>Código de barras</dt><dd>{{ $producto->codigo_barras }}</dd>
                    @endif
                </dl>
            </div>
        </article>

        @if ($relacionados->isNotEmpty())
            <section class="seccion" aria-labelledby="titulo-relacionados">
                <h2 id="titulo-relacionados" class="titulo-seccion">Más de {{ $producto->categoria->nombre }}</h2>
                <div class="rejilla">
                    @foreach ($relacionados as $producto)
                        @include('tienda._tarjeta')
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/tienda.js') }}" defer></script>
@endpush
