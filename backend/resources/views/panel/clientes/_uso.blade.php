{{-- Barra del crédito usado: verde hasta 70 %, amarilla hasta 100 %, roja al llegar al límite. --}}
@php($uso = $cliente->usoCredito())
<div class="uso-credito" title="Disponible: L {{ number_format($cliente->creditoDisponible(), 2) }}">
    <div class="uso-credito__barra" role="progressbar" aria-valuenow="{{ $uso }}" aria-valuemin="0" aria-valuemax="100" aria-label="Crédito usado">
        <span @class(['uso-credito__relleno', 'uso-credito__relleno--medio' => $uso >= 70 && $uso < 100, 'uso-credito__relleno--lleno' => $uso >= 100]) style="width: {{ $uso }}%"></span>
    </div>
    <span class="uso-credito__texto">{{ $uso }} %</span>
</div>
