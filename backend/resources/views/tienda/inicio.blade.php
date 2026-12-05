@extends('layouts.sitio')

{{-- Portada de la tienda. El catálogo con existencia en tiempo real se agrega con el módulo de Productos. --}}
@section('contenido')
    <section class="portada">
        <div class="contenedor portada__contenido">
            <h1 class="portada__titulo">{{ config('tienda.nombre') }}</h1>
            <p class="portada__lema">{{ config('tienda.lema') }}</p>
            <p class="portada__texto">
                Herramientas, materiales de construcción, eléctrico, plomería e insumos para el campo.
                Muy pronto podrá ver aquí los productos, sus precios y la cantidad disponible en tienda.
            </p>
            @if (config('tienda.whatsapp'))
                <a class="btn btn--primario" href="https://wa.me/{{ config('tienda.whatsapp') }}" target="_blank" rel="noopener">Consultar por WhatsApp</a>
            @endif
        </div>
    </section>

    <section class="seccion">
        <div class="contenedor ventajas">
            <article class="tarjeta">
                <h2>Vea antes de viajar</h2>
                <p>Consulte precio y disponibilidad desde su celular, sin tener que llegar a la tienda.</p>
            </article>
            <article class="tarjeta">
                <h2>Pida y retire</h2>
                <p>Arme su pedido en línea y retírelo en la tienda; lo apartamos para usted.</p>
            </article>
            <article class="tarjeta">
                <h2>Cotice su obra</h2>
                <p>Solicite una cotización con los materiales que necesita.</p>
            </article>
        </div>
    </section>
@endsection
