@extends('layouts.panel')

@section('titulo', 'Corte de caja')

@section('panel')
    <div class="cabecera">
        <h2>Corte de caja</h2>
        <a class="btn btn--borde" href="{{ route('panel.ventas.index') }}">Volver a ventas</a>
    </div>

    @if ($errors->any())
        <div class="alerta alerta--error" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="tarjeta" aria-labelledby="titulo-cierre">
        <h3 id="titulo-cierre">Mi caja · {{ \Illuminate\Support\Carbon::parse($resumen['fecha'])->format('d/m/Y') }}</h3>
        @if ($resumen['cerrado'])
            <p>
                Ya registró <a href="{{ route('panel.cortes-caja.show', $resumen['ultimo_corte_id']) }}">el corte de hoy</a>.
                Los movimientos posteriores se incluyen en el próximo corte.
            </p>
        @endif
        <div class="cotizacion-pie">
            <dl class="totales">
                <dt>Ventas al contado</dt><dd>@lempiras($resumen['ventas_contado'])</dd>
                <dt>Abonos recibidos</dt><dd>@lempiras($resumen['abonos'])</dd>
                <dt class="totales__total">Efectivo esperado</dt>
                <dd class="totales__total">@lempiras($resumen['efectivo_esperado'])</dd>
                <dt>Ventas al crédito</dt><dd>@lempiras($resumen['ventas_credito'])</dd>
            </dl>
            @unless ($resumen['cerrado'])
                <form method="POST" action="{{ route('panel.cortes-caja.store') }}"
                      data-confirmar="¿Registrar el corte de caja de hoy?">
                    @csrf
                    <div class="campo">
                        <label for="efectivo_contado">Efectivo contado (L)</label>
                        <input id="efectivo_contado" name="efectivo_contado" type="number"
                               min="0" max="99999999.99" step="0.01" inputmode="decimal"
                               value="{{ old('efectivo_contado') }}" @error('efectivo_contado') aria-invalid="true" @enderror required>
                        @error('efectivo_contado') <span class="campo__error">{{ $message }}</span> @enderror
                    </div>
                    <div class="campo">
                        <label for="nota">Nota</label>
                        <textarea id="nota" name="nota" rows="2" maxlength="200" aria-describedby="ayuda-nota"
                                  @error('nota') aria-invalid="true" @enderror>{{ old('nota') }}</textarea>
                        <span id="ayuda-nota" class="ayuda">Explique cualquier faltante o sobrante.</span>
                        @error('nota') <span class="campo__error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn--primario">Registrar corte</button>
                </form>
            @endunless
        </div>
    </section>

    <div class="cabecera">
        <h3>{{ auth()->user()->tieneRol('admin') ? 'Historial de cortes de caja' : 'Mis cortes de caja' }}</h3>
    </div>
    <form action="{{ route('panel.cortes-caja.index') }}" method="GET" class="filtros" data-filtros-historial>
        <div class="campo">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" maxlength="80" placeholder="Vendedor o nota">
        </div>
        <div class="campo">
            <label for="resultado">Resultado</label>
            <select id="resultado" name="resultado">
                <option value="">Todos</option>
                @foreach (\App\Models\CorteCaja::RESULTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(request('resultado') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="desde">Desde</label>
            <input id="desde" type="date" name="desde" value="{{ request('desde') }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}">
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Filtrar</button>
            <a href="{{ route('panel.cortes-caja.index') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>
    <p id="estado-historial" class="ayuda" role="status"></p>
    <div id="resultados-historial">@include('panel.caja._tabla')</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/historial-panel.js') }}" defer></script>
@endpush
