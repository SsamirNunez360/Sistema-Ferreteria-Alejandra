<?php

namespace App\Http\Controllers;

use App\Models\ModelBase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

abstract class Controller
{
    /**
     * Registros por página: ?per_page=N, 10 por defecto y 50 como máximo.
     */
    protected function porPagina(Request $request): int
    {
        return max(1, min(50, (int) $request->query('per_page', 10)));
    }

    /**
     * Antes de enviar a la papelera: si otros registros activos lo usan,
     * responde 409 con el motivo (el modelo define motivoParaNoEliminar()).
     */
    protected function verificarEliminable(Model $modelo): void
    {
        if (method_exists($modelo, 'motivoParaNoEliminar') && $motivo = $modelo->motivoParaNoEliminar()) {
            $this->detener($motivo, 409);
        }
    }

    /**
     * Corta la acción: en la API con JSON (409, 422…); en el sitio web regresa
     * a la página anterior con el mensaje en session('error').
     */
    protected function detener(string $motivo, int $estado): never
    {
        $api = request()->is('api/*') || request()->expectsJson();
        $cuerpo = $estado === 422 ? ['message' => $motivo, 'errors' => ['id' => [$motivo]]] : ['message' => $motivo];

        throw new HttpResponseException($api ? response()->json($cuerpo, $estado) : back()->with('error', $motivo));
    }

    /**
     * Borrado suave con auditoría: en una transacción bloquea la fila, verifica que se pueda
     * eliminar, guarda deleted_by y llena deleted_at (ModelBase). Si algo falla, se revierte todo.
     *
     * @param  class-string<ModelBase>  $clase
     */
    protected function enviarAPapelera(string $clase, int $id): void
    {
        DB::transaction(function () use ($clase, $id) {
            $registro = $clase::lockForUpdate()->findOrFail($id);
            $this->verificarEliminable($registro);
            $registro->delete();
        });
    }

    /**
     * Restaura un registro de la papelera (deleted_by vuelve a null y updated_by indica
     * quién restauró). 422 si el modelo define un motivo para no restaurarlo.
     *
     * @param  class-string<ModelBase>  $clase
     */
    protected function sacarDePapelera(string $clase, int $id): ModelBase
    {
        return DB::transaction(function () use ($clase, $id) {
            $registro = $clase::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if (method_exists($registro, 'motivoParaNoRestaurar') && $motivo = $registro->motivoParaNoRestaurar()) {
                $this->detener($motivo, 422);
            }

            $registro->restore();

            return $registro;
        });
    }
}
