@extends('layouts.panel')

@section('titulo', 'Detalle del corte de caja')

@section('panel')
    @if (session('estado'))
        <p class="alerta alerta--exito" role="status">{{ session('estado') }}</p>
    @endif
    <div class="cabecera">
        <h2>Corte del {{ $corte->fecha->format('d/m/Y') }}</h2>
        <a class="btn btn--borde" href="{{ route('panel.cortes-caja.index') }}">Ver cortes</a>
    </div>
    <div class="tarjeta">
        <dl class="datos datos--columnas">
            <dt>Vendedor</dt><dd>{{ $corte->creador?->name ?? '—' }}</dd>
            <dt>Registrado</dt><dd>{{ $corte->created_at->format('d/m/Y H:i') }}</dd>
            <dt>Efectivo esperado</dt><dd>@lempiras($corte->efectivo_esperado)</dd>
            <dt>Efectivo contado</dt><dd>@lempiras($corte->efectivo_contado)</dd>
            <dt>Diferencia</dt><dd>@lempiras($corte->diferencia)</dd>
            <dt>Resultado</dt><dd>{{ \App\Models\CorteCaja::RESULTADOS[$corte->resultado] }}</dd>
            @if ($corte->nota)
                <dt>Nota</dt><dd>{{ $corte->nota }}</dd>
            @endif
        </dl>
    </div>
@endsection
