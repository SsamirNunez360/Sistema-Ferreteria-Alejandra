<?php

namespace App\Providers;

use App\Models\Categoria;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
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

        // Categorías del menú y del pie de la tienda: una sola consulta por petición.
        View::composer(['partials.encabezado', 'partials.pie'], fn ($vista) => $vista->with('categoriasMenu', once(
            fn () => Categoria::where('visible', true)->whereHas('productos', fn ($q) => $q->where('publicado', true))
                ->orderBy('orden')->orderBy('nombre')->get(['id', 'nombre', 'slug'])
        )));
    }

    /**
     * @lempiras($monto)   → L 1,250.00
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

        // Tienda pública: el sondeo de existencia, por IP.
        RateLimiter::for('tienda', fn (Request $request) => Limit::perMinute(120)
            ->by($request->ip())
            ->response($demasiados));
    }
}
