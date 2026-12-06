{{-- Buscador con selector de categoría (va al catálogo). --}}
<form method="GET" action="{{ route('tienda.catalogo') }}" class="buscador" role="search">
    <label for="{{ $id ?? 'buscar' }}" class="sr-only">Buscar productos</label>
    <input id="{{ $id ?? 'buscar' }}" name="buscar" type="search" value="{{ request('buscar') }}" maxlength="80"
           placeholder="¿Qué necesita? Ej.: cemento, machete, tubo PVC" autocomplete="off">
    <label for="{{ $id ?? 'buscar' }}-categoria" class="sr-only">Categoría</label>
    <select id="{{ $id ?? 'buscar' }}-categoria" name="categoria">
        <option value="">Todas</option>
        @foreach ($categorias as $c)
            <option value="{{ $c->slug }}" @selected(request('categoria') === $c->slug)>{{ $c->nombre }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn--primario">Buscar</button>
</form>
