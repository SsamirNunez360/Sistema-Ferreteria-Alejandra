@extends('layouts.panel')

@section('titulo', $tipo === 'entrada' ? 'Entrada de mercadería' : 'Ajuste de existencia')

@section('panel')
    <div class="cabecera">
        <h2>{{ $tipo === 'entrada' ? 'Entrada de mercadería' : 'Ajuste de existencia' }}</h2>
        <a href="{{ route('panel.inventario.create', ['tipo' => $tipo === 'entrada' ? 'ajuste' : 'entrada', 'producto_id' => $seleccionado ?: null]) }}" class="btn btn--borde">
            Cambiar a {{ $tipo === 'entrada' ? 'ajuste' : 'entrada' }}
        </a>
    </div>

    <form method="POST" action="{{ route('panel.inventario.store') }}" class="tarjeta formulario" style="max-width: 640px" novalidate>
        @csrf
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        @if ($errors->any())
            <div class="alerta alerta--error" role="alert">Revise los campos marcados.</div>
        @endif

        <div class="campo">
            <label for="producto_id">Producto *</label>
            <select id="producto_id" name="producto_id" required @error('producto_id') aria-invalid="true" @enderror>
                <option value="">Elija…</option>
                @foreach ($productos as $p)
                    <option value="{{ $p->id }}" @selected(old('producto_id', $seleccionado) == $p->id)>
                        {{ $p->codigo }} · {{ $p->nombre }} (hay {{ rtrim(rtrim($p->existencia, '0'), '.') }})
                    </option>
                @endforeach
            </select>
            @error('producto_id') <span class="campo__error">{{ $message }}</span> @enderror
        </div>

        <div class="rejilla rejilla--2">
            @if ($tipo === 'ajuste')
                <div class="campo">
                    <label for="sentido">El ajuste…</label>
                    <select id="sentido" name="sentido">
                        <option value="restar" @selected(old('sentido', 'restar') === 'restar')>Resta (daño, pérdida, faltante)</option>
                        <option value="sumar" @selected(old('sentido') === 'sumar')>Suma (sobrante en el conteo)</option>
                    </select>
                </div>
            @endif
            <div class="campo">
                <label for="cantidad">Cantidad *</label>
                <input id="cantidad" name="cantidad" type="number" step="0.01" min="0.01" value="{{ old('cantidad') !== null ? abs((float) old('cantidad')) : '' }}" required @error('cantidad') aria-invalid="true" @enderror>
                @error('cantidad') <span class="campo__error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="campo">
            <label for="motivo">Motivo {{ $tipo === 'ajuste' ? '*' : '' }}</label>
            <input id="motivo" name="motivo" value="{{ old('motivo') }}" maxlength="200"
                placeholder="{{ $tipo === 'entrada' ? 'Compra a proveedor, factura 123…' : 'Conteo físico, producto dañado…' }}" @error('motivo') aria-invalid="true" @enderror>
            @error('motivo') <span class="campo__error">{{ $message }}</span> @enderror
        </div>

        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Registrar {{ $tipo }}</button>
            <a href="{{ $seleccionado ? route('panel.productos.show', $seleccionado) : route('panel.productos.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
