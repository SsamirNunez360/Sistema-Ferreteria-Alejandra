@extends('layouts.sitio')

@section('titulo', 'Acceso del personal')

@section('contenido')
    <section class="acceso">
        <div class="tarjeta acceso__tarjeta">
            <h1 class="acceso__titulo">Acceso del personal</h1>
            <p class="acceso__ayuda">Para administradores y vendedores de {{ config('tienda.nombre') }}.</p>

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf
                <div class="campo">
                    <label for="login">Usuario o correo</label>
                    <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username"
                        required autofocus @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
                    @error('login')
                        <span id="login-error" class="campo__error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <div class="acceso__contrasena">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="acceso__alternar" aria-controls="password"
                            aria-label="Mostrar contraseña" title="Mostrar contraseña" data-alternar-contrasena hidden>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
                                <circle cx="12" cy="12" r="2.5"/>
                                <path class="acceso__ojo-tachado" d="m3 3 18 18"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <span id="password-error" class="campo__error">{{ $message }}</span>
                    @enderror
                </div>

                <label class="recordar">
                    <input type="checkbox" name="recordar" value="1" @checked(old('recordar'))> Mantener la sesión iniciada
                </label>

                <button type="submit" class="btn btn--primario btn--bloque">Ingresar</button>
            </form>
        </div>
    </section>
@endsection
