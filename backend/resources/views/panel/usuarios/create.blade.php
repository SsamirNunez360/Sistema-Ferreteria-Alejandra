@extends('layouts.panel')

@section('titulo', 'Nuevo usuario')

@section('panel')
    <div class="cabecera"><h2>Nuevo usuario</h2></div>

    <form method="POST" action="{{ route('panel.usuarios.store') }}" class="tarjeta formulario">
        @csrf
        <div class="rejilla rejilla--2">
            <div class="campo">
                <label for="name">Nombre completo</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name') <span id="name-error" class="campo__error">{{ $message }}</span> @enderror
            </div>
            <div class="campo">
                <label for="username">Nombre de usuario</label>
                <input id="username" name="username" value="{{ old('username') }}" required maxlength="50"
                    autocomplete="off" autocapitalize="none" spellcheck="false"
                    @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                @error('username') <span id="username-error" class="campo__error">{{ $message }}</span> @enderror
            </div>
            <div class="campo">
                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255"
                    autocomplete="off" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <span id="email-error" class="campo__error">{{ $message }}</span> @enderror
            </div>
            <div class="campo">
                <label for="role_id">Rol</label>
                <select id="role_id" name="role_id" required
                    @error('role_id') aria-invalid="true" aria-describedby="role-error" @enderror>
                    <option value="">Seleccione un rol</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected(old('role_id') == $rol->id)>
                            {{ config('tienda.roles.' . $rol->nombre, $rol->nombre) }}
                        </option>
                    @endforeach
                </select>
                @error('role_id') <span id="role-error" class="campo__error">{{ $message }}</span> @enderror
            </div>
            <div class="campo">
                <label for="password">Contraseña inicial</label>
                <x-campo-contrasena id="password" texto-control="contraseña inicial" required minlength="8"
                    autocomplete="new-password" :aria-invalid="$errors->has('password') ? 'true' : null"
                    :aria-describedby="$errors->has('password') ? 'password-ayuda password-error' : 'password-ayuda'" />
                <span id="password-ayuda" class="ayuda">Al menos 8 caracteres, con letras y números.</span>
                @error('password') <span id="password-error" class="campo__error">{{ $message }}</span> @enderror
            </div>
            <div class="campo">
                <label for="password_confirmation">Confirmar contraseña</label>
                <x-campo-contrasena id="password_confirmation" texto-control="confirmación de contraseña" required
                    minlength="8" autocomplete="new-password" data-confirmar-contrasena="password"
                    aria-describedby="password-confirmacion-estado" />
                <span id="password-confirmacion-estado" class="campo__coincidencia" role="status"></span>
            </div>
        </div>

        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Registrar usuario</button>
            <a href="{{ route('panel.usuarios.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
