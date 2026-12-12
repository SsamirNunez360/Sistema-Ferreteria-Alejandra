<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\Role;
use App\Models\User;
use App\Support\Carrito;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configurarLimites();
        $this->configurarFormatos();
        Gate::define('administrar-personal', fn (User $usuario): bool => $usuario->activo && $usuario->tieneRol(Role::ADMIN));

        // Categorías del menú y del pie de la tienda: una sola consulta por petición.
        View::composer(['partials.encabezado', 'partials.pie'], fn ($vista) => $vista->with('categoriasMenu', once(
            fn () => Categoria::where('visible', true)->whereHas('productos', fn ($q) => $q->where('publicado', true))
                ->orderBy('orden')->orderBy('nombre')->get(['id', 'nombre', 'slug'])
        )));

        // Cuántos productos lleva el visitante en su pedido (botón "Mi pedido" del encabezado).
        View::composer('partials.encabezado', fn ($vista) => $vista->with('carritoProductos', app(Carrito::class)->totalProductos()));
    }

    /**
     * @lempiras($monto)   → L 1,250.00
     *
     * @cantidad($numero)  → 12 · 2.5 (sin ceros de más)
     */
    private function configurarFormatos(): void
    {
        Blade::directive('lempiras', fn (string $valor) => "<?php echo 'L '.number_format((float) ({$valor}), 2); ?>");
        Blade::directive('cantidad', fn (string $valor) => "<?php echo rtrim(rtrim(number_format((float) ({$valor}), 2, '.', ','), '0'), '.'); ?>");
    }

    /**
     * login: 6 intentos por minuto por cuenta e IP (alternar usuario y correo
     * no da más intentos) y 20 por minuto por IP.
     * api: 60 peticiones por minuto por usuario autenticado o IP.
     * tienda: 120 por minuto por IP para la existencia en tiempo real.
     * pedidos: 6 envíos cada 10 minutos por IP y 5 al día por teléfono, para que nadie aparte todo el inventario.
     * consultas: 10 por minuto por IP al consultar un pedido con número y teléfono.
     */
    private function configurarLimites(): void
    {
        // En la API responde JSON; en el sitio web regresa al formulario con el mensaje.
        $demasiados = function (Request $request, array $headers) {
            $mensaje = 'Demasiados intentos. Espere un minuto e intente de nuevo.';

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $mensaje], 429, $headers)
                : back()->withErrors(['login' => $mensaje])->onlyInput('login');
        };

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(6)
                ->by(mb_strtolower(trim((string) $request->input('login'))).'|'.$request->ip())
                ->response($demasiados),
            Limit::perMinute(20)->by($request->ip())->response($demasiados),
        ]);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip())
            ->response($demasiados));

        // Pedidos de la tienda: el mensaje vuelve a "Mi pedido" (web) o como JSON (API).
        $demasiadosPedidos = fn (Request $request, array $headers) => $request->is('api/*') || $request->expectsJson()
            ? response()->json(['message' => 'Ya hizo varios pedidos seguidos. Espere un momento o escríbanos por WhatsApp.'], 429, $headers)
            : back()->withErrors(['productos' => 'Ya hizo varios pedidos seguidos. Espere un momento o escríbanos por WhatsApp.'])->withInput();

        RateLimiter::for('pedidos', fn (Request $request) => [
            Limit::perMinutes(10, 6)->by('ip|'.$request->ip())->response($demasiadosPedidos),
            Limit::perDay(5)->by('tel|'.preg_replace('/\D/', '', (string) $request->input('cliente_telefono')))->response($demasiadosPedidos),
        ]);

        RateLimiter::for('consultas', fn (Request $request) => Limit::perMinute(10)->by($request->ip())->response(
            fn (Request $request, array $headers) => $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => 'Demasiadas consultas. Espere un minuto.'], 429, $headers)
                : redirect()->route('tienda.consultar')->withErrors(['numero' => 'Demasiadas consultas. Espere un minuto e intente de nuevo.'])
        ));

        // Tienda pública: el sondeo de existencia, por IP.
        RateLimiter::for('tienda', fn (Request $request) => Limit::perMinute(120)
            ->by($request->ip())
            ->response($demasiados));
    }
}
