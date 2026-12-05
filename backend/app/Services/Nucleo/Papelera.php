<?php

namespace App\Services\Nucleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Consulta y restauración de registros con borrado lógico.
 */
class Papelera
{
    /**
     * Cuántos registros hay en la papelera por tipo.
     */
    public function resumen(): array
    {
        return collect(config('papelera'))->map(fn (array $tipo, string $clave) => [
            'tipo' => $clave,
            'nombre' => $tipo[2],
            'total' => $tipo[0]::onlyTrashed()->count(),
        ])->values()->all();
    }

    /**
     * @return array{0: class-string<Model>, 1: string, 2: string}
     */
    public function tipo(string $tipo): array
    {
        $config = config("papelera.{$tipo}");

        if (! $config) {
            throw new NotFoundHttpException('Tipo de registro no válido para la papelera.');
        }

        return $config;
    }

    public function restaurar(string $tipo, int $id): Model
    {
        [$clase] = $this->tipo($tipo);

        return DB::transaction(function () use ($clase, $id) {
            $registro = $clase::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if (method_exists($registro, 'motivoParaNoRestaurar') && $motivo = $registro->motivoParaNoRestaurar()) {
                throw ValidationException::withMessages(['id' => $motivo]);
            }

            $registro->restore();

            return $registro;
        });
    }
}
