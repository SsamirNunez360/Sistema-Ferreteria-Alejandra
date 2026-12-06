<?php

namespace App\Http\Controllers\Web\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tienda en línea pública (sin cuenta). Solo muestra productos publicados de
 * categorías visibles. La existencia de cada tarjeta se refresca sola con
 * GET /api/tienda/disponibilidad (public/js/tienda.js).
 */
class TiendaController extends Controller
{
    /** Orden del catálogo: valor de ?orden => [columna, dirección, texto]. */
    public const ORDENES = [
        'nombre' => ['nombre', 'asc', 'Nombre (A-Z)'],
        'precio' => ['precio', 'asc', 'Precio: menor a mayor'],
        '-precio' => ['precio', 'desc', 'Precio: mayor a menor'],
        'nuevos' => ['created_at', 'desc', 'Más recientes'],
    ];

    public function inicio(): View
    {
        $base = fn () => Producto::enTienda()->with('categoria');
        $hayExistencia = '(existencia - existencia_reservada) > 0';

        return view('tienda.inicio', [
            'categorias' => $this->categorias(),
            'destacados' => $base()->whereNotNull('foto')->whereRaw($hayExistencia)->inRandomOrder()->take(3)->get(),
            // Pestañas de la portada (como "lo más nuevo / lo más buscado" de otras ferreterías).
            'pestanas' => [
                'nuevos' => ['Recién agregados', $base()->latest('id')->take(8)->get()],
                'economicos' => ['Precios bajos', $base()->whereRaw($hayExistencia)->orderBy('precio')->take(8)->get()],
                'ultimas' => ['Últimas unidades', $base()->conExistencia('bajo')->orderByRaw('(existencia - existencia_reservada)')->take(8)->get()],
            ],
            'totalProductos' => Producto::enTienda()->count(),
        ]);
    }

    /** GET /productos ?buscar= &categoria=slug &disponibles=1 &orden=nombre|precio|-precio|nuevos */
    public function catalogo(Request $request): View
    {
        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'disponibles' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'in:'.implode(',', array_keys(self::ORDENES))],
        ]);

        $categorias = $this->categorias();
        $categoria = isset($datos['categoria']) ? $categorias->firstWhere('slug', $datos['categoria']) : null;
        [$columna, $direccion] = self::ORDENES[$datos['orden'] ?? 'nombre'];

        $productos = Producto::enTienda()->with('categoria')
            ->buscar($datos['buscar'] ?? null)
            ->when($categoria, fn ($q) => $q->where('categoria_id', $categoria->id))
            // "Solo con existencia": lo que se puede pedir hoy (no agotado).
            ->when($request->boolean('disponibles'), fn ($q) => $q->whereRaw('(existencia - existencia_reservada) > 0'))
            ->orderBy($columna, $direccion)->orderBy('id')
            ->paginate(12)->withQueryString();

        return view('tienda.catalogo', compact('productos', 'categorias', 'categoria'));
    }

    /** GET /productos/{slug}: ficha con la existencia que se actualiza sola. */
    public function producto(string $slug): View
    {
        $producto = Producto::enTienda()->with('categoria')->where('slug', $slug)->firstOrFail();

        $relacionados = Producto::enTienda()->with('categoria')
            ->where('categoria_id', $producto->categoria_id)->whereKeyNot($producto->id)
            ->inRandomOrder()->take(4)->get();

        return view('tienda.producto', compact('producto', 'relacionados'));
    }

    /** GET /creditos: autores y licencias de las fotos de demostración. */
    public function creditos(): View
    {
        $productos = Producto::enTienda()->where('es_demo', true)->orderBy('codigo')->get()
            ->map(fn (Producto $p) => ['producto' => $p, 'credito' => \App\Support\FotosDemo::credito($p)])
            ->filter(fn ($fila) => $fila['credito']);

        return view('tienda.creditos', compact('productos'));
    }

    /** Categorías visibles con la cantidad de productos publicados. */
    private function categorias(): Collection
    {
        return Categoria::where('visible', true)
            ->withCount(['productos' => fn ($q) => $q->where('publicado', true)])
            ->orderBy('orden')->orderBy('nombre')->get();
    }
}
