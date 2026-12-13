@extends('layouts.panel')

@section('titulo', 'Personal')

@section('panel')
    <div class="cabecera">
        <h2>Personal</h2>
        <a href="{{ route('panel.usuarios.create') }}" class="btn btn--primario">+ Nuevo usuario</a>
    </div>

    @if ($usuarios->isEmpty())
        <div class="tarjeta vacio"><p>No hay usuarios registrados.</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla">
                <caption class="sr-only">Cuentas del personal</caption>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Usuario</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->name }}</td>
                            <td>{{ $usuario->username }}</td>
                            <td>{{ $usuario->email }}</td>
                            <td>{{ config('tienda.roles.' . $usuario->role?->nombre, 'Sin rol') }}</td>
                            <td>{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</td>
                            <td><a href="{{ route('panel.usuarios.edit', $usuario) }}" class="btn btn--primario btn--chico" aria-label="Editar a {{ $usuario->name }}">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $usuarios->links('partials.paginacion') }}
    @endif
@endsection
