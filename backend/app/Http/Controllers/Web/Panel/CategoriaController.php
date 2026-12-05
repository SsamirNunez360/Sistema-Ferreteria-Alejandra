<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categoria\CategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Categorías: lista de apoyo dentro de Productos. Se crean y editan en la misma página.
 */
class CategoriaController extends Controller
{
    public function index(Request $request): View
    {
        $categorias = Categoria::withCount('productos')->buscar($request->query('buscar'))
            ->orderBy('orden')->orderBy('nombre')->paginate($this->porPagina($request))->withQueryString();
        $editando = $request->filled('editar') ? Categoria::find($request->query('editar')) : null;

        return view('panel.categorias.index', compact('categorias', 'editando'));
    }

    public function store(CategoriaRequest $request): RedirectResponse
    {
        $categoria = (new Categoria)->guardarDatos($request->validated() + ['visible' => false]);

        return redirect()->route('panel.categorias.index')->with('estado', "Se creó la categoría «{$categoria->nombre}».");
    }

    public function update(CategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $categoria->guardarDatos($request->validated() + ['visible' => false]);

        return redirect()->route('panel.categorias.index')->with('estado', "Se actualizó la categoría «{$categoria->nombre}».");
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        $this->enviarAPapelera(Categoria::class, $categoria->id);

        return back()->with('estado', "Se envió la categoría «{$categoria->nombre}» a la papelera.");
    }

    public function papelera(): View
    {
        $categorias = Categoria::onlyTrashed()->with('eliminador')->orderByDesc('deleted_at')->paginate(20);

        return view('panel.categorias.papelera', compact('categorias'));
    }

    public function restaurar(int $id): RedirectResponse
    {
        $categoria = $this->sacarDePapelera(Categoria::class, $id);

        return redirect()->route('panel.categorias.index')->with('estado', "Se restauró la categoría «{$categoria->nombre}».");
    }
}
