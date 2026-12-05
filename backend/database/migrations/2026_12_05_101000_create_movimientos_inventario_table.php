<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kárdex: cada cambio de existencia. No se edita ni se borra; un error se corrige con un ajuste.
     * origen: la venta u otro registro que generó el movimiento.
     */
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->enum('tipo', ['entrada', 'ajuste', 'venta', 'anulacion_venta'])->index();
            $table->decimal('cantidad', 10, 2);
            $table->decimal('existencia_anterior', 10, 2);
            $table->decimal('existencia_resultante', 10, 2);
            $table->string('motivo', 200)->nullable();
            $table->nullableMorphs('origen');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['producto_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
