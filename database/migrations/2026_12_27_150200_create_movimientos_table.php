<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 30);
            $table->string('motivo', 255)->nullable();
            $table->unsignedInteger('stock_total_anterior');
            $table->unsignedInteger('stock_total_nuevo');
            $table->unsignedInteger('en_reparacion_anterior');
            $table->unsignedInteger('en_reparacion_nuevo');
            $table->unsignedInteger('fuera_servicio_anterior');
            $table->unsignedInteger('fuera_servicio_nuevo');
            $table->timestamps();

            $table->index(['producto_id', 'created_at']);
            $table->index(['tipo', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
