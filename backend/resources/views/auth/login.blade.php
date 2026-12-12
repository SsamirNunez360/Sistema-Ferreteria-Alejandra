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
                    <x-campo-contrasena id="password" autocomplete="current-password" required
                        :aria-invalid="$errors->has('password') ? 'true' : null"
                        :aria-describedby="$errors->has('password') ? 'password-error' : null" />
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
