<?php

namespace App\Services\Caja;

use App\Models\Abono;
use App\Models\Bitacora;
use App\Models\CorteCaja;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CortesCaja
{
    public function resumen(User $vendedor): array
    {
        return DB::transaction(function () use ($vendedor) {
            BloqueoCaja::tomar($vendedor->id);

            return $this->calcular($vendedor, now());
        }, 3);
    }

    public function cerrar(User $vendedor, float $contado, ?string $nota): CorteCaja
    {
        return DB::transaction(function () use ($vendedor, $contado, $nota) {
            BloqueoCaja::tomar($vendedor->id);
            $ahora = now();
            $resumen = $this->calcular($vendedor, $ahora);
            if ($resumen['cerrado']) {
                throw ValidationException::withMessages(['fecha' => 'Ya registró su corte de caja de hoy.']);
            }

            $esperado = $resumen['efectivo_esperado'];
            $diferencia = round($contado - $esperado, 2);
            if ($esperado > 99999999.99) {
                throw ValidationException::withMessages(['efectivo_contado' => 'El efectivo esperado supera el límite del registro.']);
            }
            if ($diferencia != 0 && blank($nota)) {
                throw ValidationException::withMessages(['nota' => 'Escriba una nota para explicar el faltante o sobrante.']);
            }

            $corte = new CorteCaja;
            $corte->forceFill([
                'fecha' => $ahora->toDateString(),
                'created_at' => $ahora,
                'efectivo_esperado' => $esperado,
                'efectivo_contado' => $contado,
                'diferencia' => $diferencia,
                'resultado' => match (true) {
                    $diferencia < 0 => 'faltante',
                    $diferencia > 0 => 'sobrante',
                    default => 'cuadrado',
                },
                'nota' => filled($nota) ? trim($nota) : null,
            ])->save();

            return $corte->load('creador');
        }, 3);
    }

    private function calcular(User $vendedor, Carbon $ahora): array
    {
        $ultimo = CorteCaja::where('created_by', $vendedor->id)->latest('fecha')->latest('id')->first();
        $fecha = $ahora->toDateString();
        $cerrado = $ultimo?->fecha->toDateString() === $fecha;
        $bitacoraId = $ultimo ? Bitacora::where([
            'modelo' => $ultimo->getTable(), 'modelo_id' => $ultimo->id, 'accion' => 'crear',
        ])->value('id') : null;

        $ventas = $this->desdeCorte(Venta::where('created_by', $vendedor->id), $ahora, $ultimo, $bitacoraId);
        $abonos = $this->desdeCorte(Abono::where('created_by', $vendedor->id), $ahora, $ultimo, $bitacoraId);
        $porForma = $ventas->selectRaw('forma_pago, SUM(total) as total')->groupBy('forma_pago')->pluck('total', 'forma_pago');
        $contado = round((float) ($porForma['contado'] ?? 0), 2);
        $credito = round((float) ($porForma['credito'] ?? 0), 2);
        $abonado = round((float) $abonos->sum('monto'), 2);

        return [
            'fecha' => $fecha,
            'cerrado' => $cerrado,
            'ultimo_corte_id' => $ultimo?->id,
            'ventas_contado' => $contado,
            'ventas_credito' => $credito,
            'abonos' => $abonado,
            'efectivo_esperado' => round($contado + $abonado, 2),
        ];
    }

    private function desdeCorte(Builder $consulta, Carbon $ahora, ?CorteCaja $ultimo, ?int $bitacoraId): Builder
    {
        $tabla = $consulta->getModel()->getTable();
        $consulta->where("{$tabla}.created_at", '<=', $ahora);

        if (! $ultimo) {
            return $consulta->where("{$tabla}.created_at", '>=', $ahora->copy()->startOfDay());
        }

        $cierre = $ultimo->created_at;

        return $consulta->where(function (Builder $q) use ($tabla, $cierre, $bitacoraId) {
            $q->where("{$tabla}.created_at", '>', $cierre);

            // En el mismo segundo, la bitácora ordena el corte y el cobro.
            if ($bitacoraId !== null) {
                $q->orWhere(fn (Builder $mismoSegundo) => $mismoSegundo
                    ->where("{$tabla}.created_at", '=', $cierre)
                    ->whereExists(fn ($b) => $b->selectRaw('1')->from('bitacoras')
                        ->whereColumn('bitacoras.modelo_id', "{$tabla}.id")
                        ->where('bitacoras.modelo', $tabla)
                        ->where('bitacoras.accion', 'crear')
                        ->where('bitacoras.id', '>', $bitacoraId)));
            }
        });
    }
}
