<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        $usuarios = User::with('role')->orderBy('username')->paginate(20);

        return view('panel.usuarios.index', compact('usuarios'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('nombre')->get();

        return view('panel.usuarios.create', compact('roles'));
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        User::create($request->validated() + ['activo' => true]);

        return redirect()->route('panel.usuarios.index')->with('estado', 'Usuario registrado correctamente.');
    }
}
