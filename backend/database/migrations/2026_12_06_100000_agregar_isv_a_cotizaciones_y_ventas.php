<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Desglose del ISV (Impuesto Sobre Ventas). Los precios ya lo incluyen:
     * total = importe_gravado + isv. La tasa se guarda en cada documento por si cambia la ley.
     */
    public function up(): void
    {
        foreach (['cotizaciones', 'ventas'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->decimal('tasa_isv', 5, 2)->default(15)->after('descuento');
                $table->decimal('importe_gravado', 10, 2)->default(0)->after('tasa_isv');
                $table->decimal('isv', 10, 2)->default(0)->after('importe_gravado');
            });

            // Registros existentes: se desglosan con la tasa general del 15 %.
            DB::table($tabla)->update(['importe_gravado' => DB::raw('ROUND(total / 1.15, 2)')]);
            DB::table($tabla)->update(['isv' => DB::raw('total - importe_gravado')]);
        }
    }

    public function down(): void
    {
        foreach (['cotizaciones', 'ventas'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn(['tasa_isv', 'importe_gravado', 'isv']));
        }
    }
};
