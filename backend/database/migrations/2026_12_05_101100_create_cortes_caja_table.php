<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cierre de caja del vendedor (módulo 5): esperado contra contado. El vendedor es created_by.
     */
    public function up(): void
    {
        Schema::create('cortes_caja', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index();
            $table->decimal('efectivo_esperado', 10, 2);
            $table->decimal('efectivo_contado', 10, 2);
            $table->decimal('diferencia', 10, 2);
            $table->enum('resultado', ['cuadrado', 'faltante', 'sobrante']);
            $table->string('nota', 200)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cortes_caja');
    }
};
