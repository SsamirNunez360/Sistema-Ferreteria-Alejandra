@extends('layouts.sitio')

@section('titulo', 'Mi pedido')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Carrito (sesión) y datos para enviar el pedido. Los precios y el disponible son los de este momento. --}}
@section('contenido')
    <div class="contenedor">
        <nav class="migas" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('inicio') }}">Inicio</a></li>
                <li aria-current="page">Mi pedido</li>
            </ol>
        </nav>

        <h1 class="pagina-titulo">Mi pedido</h1>

        @error('productos')
            <div class="alerta alerta--error" role="alert">{{ $message }}</div>
        @enderror

        @if ($lineas->isEmpty())
            <div class="vacio">
                <p>Todavía no ha agregado productos.</p>
                <a href="{{ route('tienda.catalogo') }}" class="btn btn--primario">Ver el catálogo</a>
            </div>
        @else
            <div class="carrito">
                <section aria-labelledby="titulo-productos">
                    <h2 id="titulo-productos" class="sr-only">Productos</h2>
                    <ul class="carrito__lista">
                        @foreach ($lineas as $linea)
                            @php($p = $linea['producto'])
                            @php($unidad = mb_strtolower(\App\Models\Producto::UNIDADES[$p->unidad]))
                            <li @class(['carrito__linea', 'carrito__linea--falta' => ! $linea['alcanza']])>
                                <a href="{{ route('tienda.producto', $p->slug) }}" class="carrito__imagen" tabindex="-1" aria-hidden="true">
                                    @if ($p->fotoUrl())
                                        <img src="{{ $p->fotoUrl() }}" alt="" width="88" height="88" loading="lazy">
                                    @else
                                        <span class="producto__sin-foto">@include('tienda._icono', ['slug' => $p->categoria->slug])</span>
                                    @endif
                                </a>
                                <div class="carrito__datos">
                                    <a href="{{ route('tienda.producto', $p->slug) }}" class="carrito__nombre">{{ $p->nombre }}</a>
                                    <span class="carrito__precio">@lempiras($p->precio) por {{ $unidad }}</span>
                                    @unless ($linea['alcanza'])
                                        <span class="carrito__falta">
                                            @if ($p->disponible() > 0)
                                                Solo hay @cantidad($p->disponible()) disponibles. Ajuste la cantidad.
                                            @else
                                                Se agotó. Quítelo para enviar su pedido.
                                            @endif
                                        </span>
                                    @endunless
                                </div>
                                <form method="POST" action="{{ route('tienda.carrito.cambiar', $p->id) }}" class="carrito__cantidad">
                                    @csrf
                                    @method('PATCH')
                                    <label for="cantidad-{{ $p->id }}" class="sr-only">Cantidad de {{ $p->nombre }}</label>
                                    <input id="cantidad-{{ $p->id }}" name="cantidad" type="number" value="@cantidad($linea['cantidad'])"
                                           min="{{ $p->admiteDecimales() ? '0.01' : '1' }}" step="{{ $p->admiteDecimales() ? 'any' : '1' }}" inputmode="decimal" required>
                                    <button type="submit" class="btn btn--borde btn--chico">Actualizar</button>
                                </form>
                                <strong class="carrito__subtotal">@lempiras($linea['subtotal'])</strong>
                                <form method="POST" action="{{ route('tienda.carrito.quitar', $p->id) }}" class="carrito__quitar">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="enlace-boton">Quitar<span class="sr-only"> {{ $p->nombre }}</span></button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('tienda.catalogo') }}" class="carrito__seguir">← Seguir comprando</a>
                </section>

                <aside class="carrito__resumen" aria-labelledby="titulo-enviar">
                    <dl class="carrito__total">
                        <dt>Total ({{ $lineas->count() }} {{ $lineas->count() === 1 ? 'producto' : 'productos' }})</dt>
                        <dd>@lempiras($total)</dd>
                    </dl>
                    <p class="carrito__nota">ISV incluido. Paga al recoger en la tienda.</p>

                    <h2 id="titulo-enviar" class="carrito__subtitulo">Sus datos</h2>
                    <form method="POST" action="{{ route('tienda.pedido.enviar') }}" novalidate>
                        @csrf
                        <div class="campo">
                            <label for="cliente_nombre">Nombre completo</label>
                            <input id="cliente_nombre" name="cliente_nombre" value="{{ old('cliente_nombre') }}" maxlength="120" autocomplete="name" required
                                   @error('cliente_nombre') aria-invalid="true" aria-describedby="error-nombre" @enderror>
                            @error('cliente_nombre') <span class="campo__error" id="error-nombre">{{ $message }}</span> @enderror
                        </div>
                        <div class="campo">
                            <label for="cliente_telefono">Teléfono o WhatsApp</label>
                            <input id="cliente_telefono" name="cliente_telefono" value="{{ old('cliente_telefono') }}" maxlength="9" inputmode="tel" autocomplete="tel-national" placeholder="9876-5432" required
                                   @error('cliente_telefono') aria-invalid="true" aria-describedby="error-telefono" @enderror>
                            @error('cliente_telefono') <span class="campo__error" id="error-telefono">{{ $message }}</span> @enderror
                        </div>
                        <div class="campo">
                            <label for="notas">Indicaciones <small>(opcional)</small></label>
                            <textarea id="notas" name="notas" rows="3" maxlength="500" placeholder="Por ejemplo: paso a recoger el sábado en la mañana">{{ old('notas') }}</textarea>
                            @error('notas') <span class="campo__error">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="btn btn--acento btn--bloque" @disabled($faltaExistencia)>Enviar pedido</button>
                    </form>
                    <p class="carrito__nota">
                        Apartamos los productos por {{ config('tienda.pedido_reserva_horas') }} horas mientras le llamamos para confirmar.
                    </p>
                </aside>
            </div>
        @endif
    </div>
@endsection
