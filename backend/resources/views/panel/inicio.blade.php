@extends('layouts.panel')

{{-- Inicio del panel: cuenta del usuario y accesos a los módulos que su rol puede usar. --}}
@section('titulo', 'Panel')

@section('panel')
    <div class="cabecera">
        <h2>Bienvenido, {{ $usuario->name }}</h2>
        <span class="pildora">{{ config('tienda.roles.' . $usuario->role?->nombre, 'Sin rol') }}</span>
    </div>

    @if ($pedidosNuevos > 0)
        <div class="alerta alerta--aviso aviso-panel" role="status">
            <span>Hay <strong>{{ $pedidosNuevos }}</strong> {{ $pedidosNuevos === 1 ? 'pedido en línea nuevo' : 'pedidos en línea nuevos' }} por confirmar.</span>
            <a href="{{ route('panel.pedidos.index', ['estado' => 'recibido']) }}" class="btn btn--primario btn--chico">Atender</a>
        </div>
    @endif

    <div class="modulos">
        @foreach (config('tienda.modulos') as $ruta => $modulo)
            @if ($ruta !== 'panel.inicio' && $usuario->tieneRol(...$modulo['roles']))
                <a href="{{ route($ruta) }}" class="tarjeta modulo">
                    <h3>{{ $modulo['texto'] }}</h3>
                    <p class="ayuda">Crear, buscar, editar y enviar a la papelera.</p>
                </a>
            @endif
        @endforeach
        @foreach (config('tienda.pendientes') as $pendiente)
            <div class="tarjeta modulo modulo--pendiente">
                <h3>{{ $pendiente }}</h3>
                <p class="ayuda">Próximamente.</p>
            </div>
        @endforeach
    </div>

    <div class="tarjeta" style="margin-top: 1.5rem; max-width: 560px">
        <h3>Su cuenta</h3>
        <p><strong>Usuario:</strong> {{ $usuario->username }}<br><strong>Correo:</strong> {{ $usuario->email }}</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn--borde">Cerrar sesión</button>
        </form>
    </div>
@endsection
