@extends('layouts.panel')

@section('titulo', 'Cotización '.$cotizacion->numero)

@section('panel')
    @php
        $cliente = $cotizacion->nombreCliente();
        $telefono = preg_replace('/\D/', '', (string) $cotizacion->cliente?->telefono);
        $whatsapp = match (true) {
            strlen($telefono) === 8 => 'https://wa.me/504'.$telefono,
            preg_match('/^504[0-9]{8}$/', $telefono) === 1 => 'https://wa.me/'.$telefono,
            default => 'https://web.whatsapp.com/',
        };
        $pdf = route('panel.cotizaciones.pdf', $cotizacion, absolute: false);
    @endphp

    <div class="cabecera">
        <div>
            <h2>Cotización {{ $cotizacion->numero }}</h2>
            <span class="ayuda">{{ $cliente }}</span>
        </div>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.cotizaciones.index') }}" class="btn btn--borde">← Volver</a>
            <a href="{{ $pdf }}" download="Cotizacion-{{ $cotizacion->numero }}.pdf" class="btn btn--borde" data-descargar-cotizacion>Descargar PDF</a>
            <a href="{{ route('panel.cotizaciones.imprimir', $cotizacion) }}" class="btn btn--borde" target="_blank" rel="noopener">Imprimir</a>
            <a href="{{ $whatsapp }}" class="btn btn--whatsapp" target="_blank" rel="noopener noreferrer" data-abrir-whatsapp>Abrir WhatsApp</a>
            @if ($cotizacion->editable())
                <a href="{{ route('panel.ventas.create', ['cotizacion_id' => $cotizacion->id]) }}" class="btn btn--primario">Cobrar cotización</a>
                <a href="{{ route('panel.cotizaciones.edit', $cotizacion) }}" class="btn btn--primario">Editar</a>
            @endif
            @if ($cotizacion->estado !== 'aceptada')
                <form method="POST" action="{{ route('panel.cotizaciones.destroy', $cotizacion) }}" data-confirmar="¿Anular la cotización {{ $cotizacion->numero }}? Un administrador puede restaurarla desde Anuladas.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--peligro">Anular</button>
                </form>
            @endif
        </div>
    </div>

    <p class="alerta alerta--aviso" role="status" data-adjuntar-cotizacion hidden>
        En WhatsApp, elija <strong>Adjuntar → Documento</strong> y seleccione <strong>Cotizacion-{{ $cotizacion->numero }}.pdf</strong> en sus descargas.
        Si el archivo no aparece, pulse <strong>Descargar PDF</strong>.
    </p>
    <noscript><p class="ayuda">Descargue el PDF y adjúntelo en WhatsApp.</p></noscript>

    @if ($cotizacion->estado === 'vencida')
        <div class="alerta alerta--aviso" role="status">Venció el {{ $cotizacion->vence_el->format('d/m/Y') }}. Para cotizar de nuevo con los precios de hoy, haga una cotización nueva.</div>
    @endif

    <div class="tarjeta">
        <dl class="datos datos--columnas">
            <dt>Estado</dt><dd>@include('panel.cotizaciones._estado')</dd>
            <dt>Fecha</dt><dd>{{ $cotizacion->fecha->format('d/m/Y') }}</dd>
            <dt>Válida hasta</dt><dd>{{ $cotizacion->vence_el->format('d/m/Y') }} ({{ $cotizacion->vigencia_dias }} días)</dd>
            <dt>Cliente</dt><dd>{{ $cliente }}@if ($cotizacion->cliente) <span class="ayuda">(registrado)</span>@endif</dd>
        </dl>
    </div>

    <div class="tabla-contenedor" style="margin-top: 1.25rem">
        @include('panel.cotizaciones._detalle')
    </div>

    @if ($cotizacion->notas)
        <div class="tarjeta" style="margin-top: 1.25rem">
            <h3>Notas</h3>
            <p>{!! nl2br(e($cotizacion->notas)) !!}</p>
        </div>
    @endif

    <p class="auditoria">
        Hecha por {{ $cotizacion->creador?->name ?? '—' }} el {{ $cotizacion->created_at?->format('d/m/Y H:i') }}
        @if ($cotizacion->updated_by)
            <br>Última edición por {{ $cotizacion->editor?->name }} el {{ $cotizacion->updated_at?->format('d/m/Y H:i') }}
        @endif
    </p>
@endsection

@push('scripts')
    <script src="{{ asset('js/compartir-cotizacion.js') }}" defer></script>
@endpush
