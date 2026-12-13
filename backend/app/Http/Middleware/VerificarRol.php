<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso en rutas: ->middleware('rol:admin') o ->middleware('rol:admin,vendedor')
 * En la API responde JSON 403; en el sitio web muestra la página 403.
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user?->activo || ! $user->loadMissing('role')->tieneRol(...$roles)) {
            $mensaje = 'No tiene permiso para esta acción.';

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $mensaje], 403)
                : abort(403, $mensaje);
        }

        return $next($request);
    }
}
