<footer class="pie">
    <div class="contenedor pie__columnas">
        <section>
            <strong class="pie__nombre">{{ config('tienda.nombre') }}</strong>
            <p class="pie__texto">{{ config('tienda.lema') }}</p>
        </section>

        <section>
            <h2 class="pie__titulo">Categorías</h2>
            <ul class="pie__lista">
                @foreach ($categoriasMenu as $c)
                    <li><a href="{{ route('tienda.catalogo', ['categoria' => $c->slug]) }}">{{ $c->nombre }}</a></li>
                @endforeach
            </ul>
        </section>

        <section>
            <h2 class="pie__titulo">Visítenos</h2>
            <p class="pie__texto">
                {{ config('tienda.direccion') }}
                @if (config('tienda.horario'))<br>{{ config('tienda.horario') }}@endif
            </p>
        </section>

        <section>
            <h2 class="pie__titulo">Contacto</h2>
            <ul class="pie__lista">
                @if (config('tienda.telefono'))
                    <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('tienda.telefono')) }}">Tel. {{ config('tienda.telefono') }}</a></li>
                @endif
                @if (config('tienda.whatsapp'))
                    <li><a href="https://wa.me/{{ config('tienda.whatsapp') }}" target="_blank" rel="noopener">WhatsApp</a></li>
                @endif
                @if (config('tienda.facebook'))
                    <li><a href="{{ config('tienda.facebook') }}" target="_blank" rel="noopener">Facebook</a></li>
                @endif
            </ul>
        </section>
    </div>

    <div class="pie__base">
        <div class="contenedor pie__base-contenido">
            <span>© {{ date('Y') }} {{ config('tienda.nombre') }}</span>
            <span>Los precios y la existencia pueden cambiar sin previo aviso. <a href="{{ route('tienda.creditos') }}">Créditos de las fotos</a></span>
        </div>
    </div>
</footer>
