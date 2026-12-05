<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo 1 · Productos e inventario. La existencia solo cambia con movimientos (kárdex).
     */
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->string('codigo', 20)->unique();
            $table->string('codigo_barras', 20)->nullable()->unique();
            $table->string('nombre', 120)->index();
            $table->string('slug', 140)->unique();
            $table->string('marca', 60)->nullable();
            $table->text('descripcion')->nullable();
            $table->enum('unidad', ['unidad', 'metro', 'libra', 'galon', 'bolsa', 'caja', 'rollo', 'par']);
            $table->decimal('precio', 10, 2);
            $table->decimal('existencia', 10, 2)->default(0);
            $table->decimal('existencia_reservada', 10, 2)->default(0);
            $table->decimal('existencia_minima', 10, 2)->default(0);
            $table->string('foto')->nullable();
            $table->boolean('publicado')->default(true)->index();
            $table->boolean('es_demo')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
