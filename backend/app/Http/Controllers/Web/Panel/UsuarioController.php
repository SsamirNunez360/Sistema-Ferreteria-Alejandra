<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Http\Requests\Usuario\UpdateUsuarioRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Nucleo\ProteccionUsuarios;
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

    public function edit(User $usuario): View
    {
        $roles = Role::orderBy('nombre')->get();

        return view('panel.usuarios.edit', compact('usuario', 'roles'));
    }

    public function update(UpdateUsuarioRequest $request, User $usuario, ProteccionUsuarios $proteccion): RedirectResponse
    {
        $proteccion->actualizar($request->user(), $usuario->id, $request->validated());

        return to_route('panel.usuarios.index')->with('estado', 'Usuario actualizado correctamente.');
    }
}
