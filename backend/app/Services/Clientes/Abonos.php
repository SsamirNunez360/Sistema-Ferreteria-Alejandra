<?php

namespace App\Services\Clientes;

use App\Models\Abono;
use App\Models\Cliente;
use App\Models\Venta;
use App\Services\Caja\BloqueoCaja;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Abonos a las ventas al crédito. En una transacción bloquea el cliente y sus ventas pendientes,
 * registra el abono, sube "pagado" de la venta (y la marca pagada al completarse) y baja el saldo del cliente.
 */
class Abonos
{
    /**
     * Abono a la cuenta del cliente: se aplica primero a la venta más antigua (FIFO).
     * Un mismo pago puede saldar varias ventas: se guarda un abono por cada una.
     *
     * @return Collection<int, Abono>
     */
    public function abonarCuenta(Cliente $cliente, float $monto, ?string $nota = null): Collection
    {
        return DB::transaction(function () use ($cliente, $monto, $nota) {
            BloqueoCaja::tomar(Auth::id());
            $cliente = Cliente::lockForUpdate()->findOrFail($cliente->id);
            $monto = round($monto, 2);
            $this->validarMonto($monto, (float) $cliente->saldo, 'El cliente no tiene saldo pendiente.');

            $ventas = $cliente->ventas()->where('forma_pago', 'credito')->where('estado', 'pendiente')
                ->orderBy('fecha')->orderBy('id')->lockForUpdate()->get();

            $abonos = collect();
            $restante = $monto;
            foreach ($ventas as $venta) {
                if ($restante <= 0) {
                    break;
                }
                $parte = min($restante, $venta->pendiente());
                $abonos->push($this->aplicar($venta, $parte, $nota));
                $restante = round($restante - $parte, 2);
            }

            $this->bajarSaldo($cliente, $monto - $restante);

            return $abonos;
        }, 3);
    }

    /** Abono a una venta en particular (desde la ficha de la venta). */
    public function abonarVenta(Venta $venta, float $monto, ?string $nota = null): Abono
    {
        return DB::transaction(function () use ($venta, $monto, $nota) {
            BloqueoCaja::tomar(Auth::id());
            $cliente = Cliente::lockForUpdate()->findOrFail($venta->cliente_id);
            $venta = Venta::lockForUpdate()->findOrFail($venta->id);

            if ($venta->forma_pago !== 'credito') {
                throw ValidationException::withMessages(['monto' => 'Solo las ventas al crédito reciben abonos.']);
            }

            $monto = round($monto, 2);
            $this->validarMonto($monto, $venta->pendiente(), 'Esta venta ya está pagada.');
            $abono = $this->aplicar($venta, $monto, $nota);
            $this->bajarSaldo($cliente, $monto);

            return $abono;
        }, 3);
    }

    private function aplicar(Venta $venta, float $monto, ?string $nota): Abono
    {
        $abono = new Abono;
        $abono->venta_id = $venta->id;
        $abono->monto = $monto;
        $abono->fecha = today();
        $abono->nota = filled($nota) ? trim($nota) : null;
        $abono->created_by = Auth::id();
        $abono->save();

        $venta->pagado = round((float) $venta->pagado + $monto, 2);
        if ($venta->pendiente() <= 0) {
            $venta->estado = 'pagada';
        }
        $venta->save();

        return $abono->setRelation('venta', $venta);
    }

    private function bajarSaldo(Cliente $cliente, float $monto): void
    {
        $cliente->saldo = max(0, round((float) $cliente->saldo - $monto, 2));
        $cliente->saveQuietly(); // El movimiento de dinero ya queda en la bitácora como abono.
    }

    private function validarMonto(float $monto, float $maximo, string $sinDeuda): void
    {
        if ($maximo <= 0) {
            throw ValidationException::withMessages(['monto' => $sinDeuda]);
        }
        if ($monto <= 0) {
            throw ValidationException::withMessages(['monto' => 'El abono debe ser mayor que cero.']);
        }
        if ($monto > $maximo) {
            throw ValidationException::withMessages(['monto' => 'El abono no puede ser mayor que lo pendiente: L '.number_format($maximo, 2).'.']);
        }
    }
}
