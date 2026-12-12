{{-- Campos compartidos por crear y editar. La existencia no se edita aquí: se usa una entrada o un ajuste. --}}
@if ($errors->any())
    <div class="alerta alerta--error" role="alert">Revise los campos marcados.</div>
@endif

<div class="rejilla">
    <div class="campo">
        <label for="codigo">Código{{ $producto->exists ? ' *' : '' }}</label>
        @if ($producto->exists)
            <input id="codigo" name="codigo" value="{{ old('codigo', $producto->codigo) }}" required maxlength="20" @error('codigo') aria-invalid="true" @enderror>
            @error('codigo') <span class="campo__error">{{ $message }}</span> @enderror
        @else
            <input id="codigo" readonly data-codigo-producto placeholder="Seleccione una categoría" aria-describedby="codigo-ayuda">
            <span id="codigo-ayuda" class="ayuda" role="status">El código se asigna al guardar.</span>
        @endif
    </div>
    <div class="campo">
        <label for="codigo_barras">Código de barras</label>
        <input id="codigo_barras" name="codigo_barras" value="{{ old('codigo_barras', $producto->codigo_barras) }}" maxlength="20" inputmode="numeric" @error('codigo_barras') aria-invalid="true" @enderror>
        @error('codigo_barras') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="categoria_id">Categoría *</label>
        <select id="categoria_id" name="categoria_id" required @error('categoria_id') aria-invalid="true" @enderror>
            <option value="">Elija…</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria->id }}" @unless ($producto->exists) data-codigo-url="{{ route('panel.productos.siguiente-codigo', $categoria, absolute: false) }}" @endunless @selected(old('categoria_id', $producto->categoria_id) == $categoria->id)>{{ $categoria->nombre }}</option>
            @endforeach
        </select>
        @error('categoria_id') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
</div>

<div class="rejilla">
    <div class="campo" style="grid-column: span 2">
        <label for="nombre">Nombre *</label>
        <input id="nombre" name="nombre" value="{{ old('nombre', $producto->nombre) }}" required maxlength="120" @error('nombre') aria-invalid="true" @enderror>
        @error('nombre') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="marca">Marca</label>
        <input id="marca" name="marca" value="{{ old('marca', $producto->marca) }}" maxlength="60">
        @error('marca') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
</div>

<div class="rejilla">
    <div class="campo">
        <label for="unidad">Unidad de venta *</label>
        <select id="unidad" name="unidad" required>
            @foreach (\App\Models\Producto::UNIDADES as $valor => $texto)
                <option value="{{ $valor }}" @selected(old('unidad', $producto->unidad) === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
        @error('unidad') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="precio">Precio de venta (L) *</label>
        <input id="precio" name="precio" type="number" step="0.01" min="0.01" value="{{ old('precio', $producto->precio) }}" required @error('precio') aria-invalid="true" @enderror>
        @error('precio') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="existencia_minima">Existencia mínima</label>
        <input id="existencia_minima" name="existencia_minima" type="number" step="0.01" min="0" value="{{ old('existencia_minima', $producto->existencia_minima) }}" @error('existencia_minima') aria-invalid="true" @enderror>
        <span class="ayuda">Por debajo de esto se marca "Últimas unidades".</span>
        @error('existencia_minima') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
</div>

@unless ($producto->exists)
    <div class="campo" style="max-width: 280px">
        <label for="existencia_inicial">Existencia inicial</label>
        <input id="existencia_inicial" name="existencia_inicial" type="number" step="0.01" min="0" value="{{ old('existencia_inicial') }}" @error('existencia_inicial') aria-invalid="true" @enderror>
        <span class="ayuda">Queda en el kárdex como primera entrada.</span>
        @error('existencia_inicial') <span class="campo__error">{{ $message }}</span> @enderror
    </div>
@endunless

<div class="campo">
    <label for="descripcion">Descripción</label>
    <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000">{{ old('descripcion', $producto->descripcion) }}</textarea>
    @error('descripcion') <span class="campo__error">{{ $message }}</span> @enderror
</div>

<div class="rejilla rejilla--2">
    <div class="campo">
        <label for="foto">Foto (JPG, PNG o WebP, máx. 2 MB)</label>
        <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" @error('foto') aria-invalid="true" @enderror>
        @error('foto') <span class="campo__error">{{ $message }}</span> @enderror
        @if ($producto->foto)
            <img class="miniatura" src="{{ $producto->fotoUrl() }}" alt="Foto actual">
            <label class="casilla"><input type="checkbox" name="quitar_foto" value="1"> Quitar la foto actual</label>
        @endif
    </div>
    <div>
        <label class="casilla">
            <input type="hidden" name="publicado" value="0">
            <input type="checkbox" name="publicado" value="1" @checked(old('publicado', $producto->publicado))> Publicado en la tienda en línea
        </label>
    </div>
</div>
