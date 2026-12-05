{{-- Botón para enviar a la papelera con confirmación. Uso: @include('partials.eliminar', ['accion' => ..., 'nombre' => ...]) --}}
<form method="POST" action="{{ $accion }}" data-confirmar="¿Enviar «{{ $nombre }}» a la papelera? Podrá restaurarlo después.">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn--peligro {{ $clase ?? 'btn--chico' }}">Eliminar</button>
</form>
