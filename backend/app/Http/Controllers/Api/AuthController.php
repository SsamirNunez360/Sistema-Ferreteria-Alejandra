<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/login — con usuario o correo y contraseña.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with('role')->where($request->campo(), $request->valor())->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return response()->json(['message' => __('auth.failed')], 401);
        }

        if (! $user->activo) {
            return response()->json(['message' => __('auth.inactivo')], 403);
        }

        $minutos = config('sanctum.expiration');
        $expira = now()->addMinutes($minutos);
        $token = $user->createToken('api', ['*'], $expira)->plainTextToken;
        Bitacora::registrar('login', $user, "Inicio de sesión de {$user->username}", usuario: $user);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expira_en' => $expira->toIso8601String(),
            'usuario' => new UserResource($user),
        ]);
    }

    /**
     * POST /api/logout — revoca solo el token con el que se hizo la petición.
     */
    public function logout(Request $request): JsonResponse
    {
        Bitacora::registrar('logout', $request->user(), "Cierre de sesión de {$request->user()->username}");
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /**
     * GET /api/me — datos del usuario autenticado.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }
}
