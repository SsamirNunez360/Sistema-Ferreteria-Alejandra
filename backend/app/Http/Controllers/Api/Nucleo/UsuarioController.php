<?php

namespace App\Http\Controllers\Api\Nucleo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Http\Requests\Usuario\UpdateUsuarioRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Nucleo\ProteccionUsuarios;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UsuarioController extends Controller
{
    public function __construct(private ProteccionUsuarios $proteccion) {}

    /**
     * GET /api/usuarios?buscar=&orden=&per_page=&page=&role_id=&activo=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $usuarios = User::query()
            ->with('role')
            ->filtrar($request)
            ->when($request->filled('role_id'), fn ($q) => $q->where('role_id', (int) $request->query('role_id')))
            ->when($request->filled('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return UserResource::collection($usuarios);
    }

    public function show(int $id): UserResource
    {
        return new UserResource(User::with('role')->findOrFail($id));
    }

    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $usuario = new User;
        $usuario->role_id = $datos['role_id'];
        $usuario->name = $datos['name'];
        $usuario->username = $datos['username'];
        $usuario->email = $datos['email'];
        $usuario->password = $datos['password'];
        $usuario->activo = $datos['activo'] ?? true;
        $usuario->save();

        return (new UserResource($usuario->load('role')))->response()->setStatusCode(201);
    }

    public function update(UpdateUsuarioRequest $request, int $id): UserResource
    {
        $usuario = User::findOrFail($id);
        $datos = $request->validated();

        $this->proteccion->validarCambio($request->user(), $usuario, $datos);

        foreach (['role_id', 'name', 'username', 'email', 'activo'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $usuario->{$campo} = $datos[$campo];
            }
        }

        if (! empty($datos['password'])) {
            $usuario->password = $datos['password'];
            $usuario->tokens()->delete();
        }

        $usuario->save();

        return new UserResource($usuario->load('role'));
    }

    /**
     * Borrado lógico: el usuario va a la papelera y se cierran sus sesiones.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $usuario = User::findOrFail($id);

        $this->proteccion->validarEliminacion($request->user(), $usuario);

        $usuario->tokens()->delete();
        $usuario->delete();

        return response()->json(null, 204);
    }
}
