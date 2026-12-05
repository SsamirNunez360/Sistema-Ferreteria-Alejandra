{{-- Formulario GET: los criterios viajan en la URL y la paginación los conserva (withQueryString). --}}
<form method="GET" action="{{ route('panel.productos.index') }}" class="filtros" role="search">
    <div class="campo">
        <label for="buscar">Buscar</label>
        <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Código, código de barras, nombre o marca">
    </div>
    <div class="campo">
        <label for="categoria_id">Categoría</label>
        <select id="categoria_id" name="categoria_id">
            <option value="">Todas</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria->id }}" @selected(request('categoria_id') == $categoria->id)>{{ $categoria->nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="campo">
        <label for="existencia">Existencia</label>
        <select id="existencia" name="existencia">
            <option value="">Todas</option>
            @foreach (\App\Models\Producto::ESTADOS as $valor => $texto)
                <option value="{{ $valor }}" @selected(request('existencia') === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </div>
    <div class="campo">
        <label for="publicado">En la tienda</label>
        <select id="publicado" name="publicado">
            <option value="">Todos</option>
            <option value="1" @selected(request('publicado') === '1')>Publicado</option>
            <option value="0" @selected(request('publicado') === '0')>Oculto</option>
        </select>
    </div>
    <div class="filtros__botones">
        <button type="submit" class="btn btn--primario">Buscar</button>
        <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">Limpiar</a>
    </div>
</form>
