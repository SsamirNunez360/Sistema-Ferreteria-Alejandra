<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Inicio y cierre de sesión del sitio (sesión de Laravel con cookie y protección CSRF).
 * La API usa tokens de Sanctum en Api\AuthController.
 */
class SesionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = User::with('role')->where($request->campo(), $request->valor())->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['login' => __('auth.failed')])->onlyInput('login');
        }

        if (! $user->activo) {
            return back()->withErrors(['login' => __('auth.inactivo')])->onlyInput('login');
        }

        Auth::login($user, $request->boolean('recordar'));
        $request->session()->regenerate();
        Bitacora::registrar('login', $user, "Inicio de sesión web de {$user->username}", usuario: $user);

        return redirect()->intended(route('panel.inicio'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        Bitacora::registrar('logout', $user, "Cierre de sesión web de {$user->username}", usuario: $user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio')->with('estado', 'Sesión cerrada correctamente.');
    }
}
