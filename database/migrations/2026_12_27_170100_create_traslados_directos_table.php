<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traslados_directos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_origen_id')->constrained('pedidos')->restrictOnDelete();
            $table->foreignId('pedido_destino_id')->constrained('pedidos')->restrictOnDelete();
            $table->foreignId('pedido_item_origen_id')->constrained('pedido_items')->restrictOnDelete();
            $table->foreignId('pedido_item_destino_id')->constrained('pedido_items')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->date('fecha');
            $table->boolean('mismo_dia')->default(false);
            $table->string('notas', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['pedido_origen_id', 'pedido_destino_id']);
            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traslados_directos');
    }
};
