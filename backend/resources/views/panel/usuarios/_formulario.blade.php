@php
    $usuario ??= null;
    $esPropia = $usuario?->is(auth()->user()) ?? false;
@endphp

<div class="rejilla rejilla--2">
    <div class="campo">
        <label for="name">Nombre completo</label>
        <input id="name" name="name" value="{{ old('name', $usuario?->name) }}" required maxlength="255"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name') <span id="name-error" class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="username">Nombre de usuario</label>
        <input id="username" name="username" value="{{ old('username', $usuario?->username) }}" required maxlength="50"
            autocomplete="off" autocapitalize="none" spellcheck="false"
            @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
        @error('username') <span id="username-error" class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email', $usuario?->email) }}" required maxlength="255"
            autocomplete="off" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email') <span id="email-error" class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="role_id">Rol</label>
        <select id="role_id" name="role_id" required @disabled($esPropia)
            @error('role_id') aria-invalid="true" aria-describedby="role-error" @enderror>
            <option value="">Seleccione un rol</option>
            @foreach ($roles as $rol)
                <option value="{{ $rol->id }}" @selected(($esPropia ? $usuario->role_id : old('role_id', $usuario?->role_id)) == $rol->id)>
                    {{ config('tienda.roles.' . $rol->nombre, $rol->nombre) }}
                </option>
            @endforeach
        </select>
        @error('role_id') <span id="role-error" class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="password">{{ $usuario ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' }}</label>
        <x-campo-contrasena id="password" :texto-control="$usuario ? 'nueva contraseña' : 'contraseña inicial'" :required="! $usuario" minlength="8"
            autocomplete="new-password" :aria-invalid="$errors->has('password') ? 'true' : null"
            :aria-describedby="$errors->has('password') ? 'password-ayuda password-error' : 'password-ayuda'" />
        <span id="password-ayuda" class="ayuda">@if ($usuario) Deje el campo vacío para conservar la contraseña actual. @endif Al menos 8 caracteres, con letras y números.</span>
        @error('password') <span id="password-error" class="campo__error">{{ $message }}</span> @enderror
    </div>
    <div class="campo">
        <label for="password_confirmation">Confirmar contraseña</label>
        <x-campo-contrasena id="password_confirmation" texto-control="confirmación de contraseña" :required="! $usuario"
            minlength="8" autocomplete="new-password" data-confirmar-contrasena="password"
            aria-describedby="password-confirmacion-estado" />
        <span id="password-confirmacion-estado" class="campo__coincidencia" role="status"></span>
    </div>
    @if ($usuario)
        <div class="campo">
            @unless ($esPropia)
                <input type="hidden" name="activo" value="0">
            @endunless
            <label class="casilla" for="activo">
                <input id="activo" name="activo" type="checkbox" value="1" @disabled($esPropia)
                    @checked($esPropia ? $usuario->activo : old('activo', $usuario->activo))
                    @error('activo') aria-invalid="true" aria-describedby="activo-error" @enderror>
                Cuenta activa
            </label>
            @if ($esPropia)
                <span class="ayuda">El rol y el estado de su propia cuenta están protegidos.</span>
            @endif
            @error('activo') <span id="activo-error" class="campo__error">{{ $message }}</span> @enderror
        </div>
    @endif
</div>
