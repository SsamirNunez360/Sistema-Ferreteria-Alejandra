<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Producto\StoreProductoRequest;
use App\Http\Requests\Producto\UpdateProductoRequest;
use App\Models\Categoria;
use App\Models\Producto;
use App\Services\Inventario\Inventario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Módulo 1 · Productos (panel Blade).
 * Búsqueda por código, código de barras, nombre o marca; filtros por categoría, existencia y publicación.
 */
class ProductoController extends Controller
{
    public function __construct(private Inventario $inventario) {}

    public function index(Request $request): View
    {
        $productos = Producto::query()->with('categoria')->buscar($request->query('buscar'))
            ->when($request->filled('categoria_id'), fn ($q) => $q->where('categoria_id', (int) $request->query('categoria_id')))
            ->when($request->filled('publicado'), fn ($q) => $q->where('publicado', $request->boolean('publicado')))
            ->conExistencia($request->query('existencia'))
            ->orderBy('nombre')
            ->paginate($this->porPagina($request))->withQueryString();

        return view('panel.productos.index', [
            'productos' => $productos,
            'categorias' => Categoria::orderBy('orden')->orderBy('nombre')->get(['id', 'nombre']),
            'filtrando' => collect(['buscar', 'categoria_id', 'existencia', 'publicado'])->contains(fn ($c) => $request->filled($c)),
        ]);
    }

    public function create(): View
    {
        $producto = new Producto;
        $producto->unidad = 'unidad';
        $producto->publicado = true;
        $producto->existencia_minima = 0;

        return view('panel.productos.create', $this->catalogos($producto));
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $producto = DB::transaction(function () use ($request) {
            $datos = $this->datos($request);
            $categoria = Categoria::lockForUpdate()->findOrFail($datos['categoria_id']);
            $datos['codigo'] = $categoria->siguienteCodigoProducto();
            $producto = (new Producto)->guardarDatos($datos, $request->file('foto'));

            if ((float) $request->input('existencia_inicial') > 0) {
                $this->inventario->mover($producto, 'entrada', (float) $request->input('existencia_inicial'), 'Existencia inicial');
            }

            return $producto;
        });

        return redirect()->route('panel.productos.show', $producto)
            ->with('estado', "Se registró el producto «{$producto->nombre}».");
    }

    public function siguienteCodigo(Categoria $categoria): JsonResponse
    {
        return response()->json(['codigo' => $categoria->siguienteCodigoProducto()])
            ->header('Cache-Control', 'no-store');
    }

    public function show(Producto $producto): View
    {
        $producto->load(['categoria', 'creador', 'editor']);
        $movimientos = $producto->movimientos()->with('usuario')->limit(10)->get();

        return view('panel.productos.show', compact('producto', 'movimientos'));
    }

    public function edit(Producto $producto): View
    {
        return view('panel.productos.edit', $this->catalogos($producto));
    }

    public function update(UpdateProductoRequest $request, Producto $producto): RedirectResponse
    {
        $producto->guardarDatos($this->datos($request), $request->file('foto'), $request->boolean('quitar_foto'));

        return redirect()->route('panel.productos.show', $producto)
            ->with('estado', "Se actualizó el producto «{$producto->nombre}».");
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $this->enviarAPapelera(Producto::class, $producto->id);
        $volver = str_contains(url()->previous(), '/panel/productos/') ? route('panel.productos.index') : url()->previous();

        return redirect()->to($volver)->with('estado', "Se envió «{$producto->nombre}» a la papelera.");
    }

    public function papelera(Request $request): View
    {
        $productos = Producto::onlyTrashed()->with(['categoria', 'eliminador'])->buscar($request->query('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString();

        return view('panel.productos.papelera', compact('productos'));
    }

    public function restaurar(int $id): RedirectResponse
    {
        $producto = $this->sacarDePapelera(Producto::class, $id);

        return redirect()->route('panel.productos.papelera')->with('estado', "Se restauró «{$producto->nombre}».");
    }

    /** La casilla sin marcar no se envía: se interpreta como "no publicado". */
    private function datos(Request $request): array
    {
        return $request->safe()->except(['foto', 'quitar_foto', 'existencia_inicial']) + ['publicado' => false];
    }

    private function catalogos(Producto $producto): array
    {
        return [
            'producto' => $producto,
            'categorias' => Categoria::orderBy('orden')->orderBy('nombre')->get(['id', 'nombre']),
        ];
    }
}
