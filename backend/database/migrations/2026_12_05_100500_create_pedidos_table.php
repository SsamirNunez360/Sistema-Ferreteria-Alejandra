<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo 3 · Pedidos en línea. Reservan existencia; al entregarse se crea la venta (ventas.pedido_id).
     * created_by es nulo cuando lo envía un visitante desde la tienda.
     */
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 12)->nullable()->unique();
            $table->string('cliente_nombre', 120);
            $table->string('cliente_telefono', 8)->index();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            $table->text('notas')->nullable();
            $table->enum('estado', ['recibido', 'confirmado', 'listo', 'entregado', 'cancelado'])->default('recibido')->index();
            $table->decimal('total', 10, 2);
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
        Schema::dropIfExists('pedidos');
    }
};
