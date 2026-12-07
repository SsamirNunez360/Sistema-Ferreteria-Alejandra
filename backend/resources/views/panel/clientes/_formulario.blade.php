{{-- Campos de crear y editar. El saldo no se edita: lo cambian las ventas al crédito y los abonos. --}}
@if ($errors->any())
    <div class="alerta alerta--error" role="alert">Revise los campos marcados.</div>
@endif

<div class="rejilla rejilla--2">
    <div class="campo">
        <label for="nombre">Nombre completo o razón social *</label>
        <input id="nombre" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required maxlength="120" autocomplete="off" @error('nombre') aria-invalid="true" @enderror>
        @error('nombre') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="identidad">DNI o RTN</label>
        <input id="identidad" name="identidad" value="{{ old('identidad', $cliente->identidadLegible()) }}" maxlength="17" inputmode="numeric" placeholder="0801-1990-12345" @error('identidad') aria-invalid="true" @enderror>
        <span class="ayuda">DNI de 13 dígitos o RTN de 14. Con o sin guiones.</span>
        @error('identidad') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
</div>

<div class="rejilla rejilla--2">
    <div class="campo">
        <label for="telefono">Teléfono</label>
        <input id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefonoLegible()) }}" maxlength="9" inputmode="tel" placeholder="9876-5432" @error('telefono') aria-invalid="true" @enderror>
        @error('telefono') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="direccion">Dirección</label>
        <input id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion) }}" maxlength="200" placeholder="Aldea, barrio o colonia" @error('direccion') aria-invalid="true" @enderror>
        @error('direccion') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
</div>

<div class="rejilla rejilla--2">
    <div class="campo">
        <label for="limite_credito">Límite de crédito (L)</label>
        @if (auth()->user()->tieneRol('admin'))
            <input id="limite_credito" name="limite_credito" type="number" step="0.01" min="0" value="{{ old('limite_credito', (float) $cliente->limite_credito) }}" @error('limite_credito') aria-invalid="true" @enderror>
            <span class="ayuda">0 = solo compra al contado.@if ($cliente->exists && (float) $cliente->saldo > 0) Saldo actual: L {{ number_format((float) $cliente->saldo, 2) }}.@endif</span>
        @else
            <input id="limite_credito" value="{{ $cliente->tieneCredito() ? number_format((float) $cliente->limite_credito, 2) : 'Solo contado' }}" disabled>
            <span class="ayuda">Solo el administrador asigna el crédito.</span>
        @endif
        @error('limite_credito') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div>
        <label class="casilla" style="margin-top: 2rem">
            <input type="hidden" name="activo" value="0">
            <input type="checkbox" name="activo" value="1" @checked(old('activo', $cliente->activo))> Cliente activo (puede comprar)
        </label>
    </div>
</div>
