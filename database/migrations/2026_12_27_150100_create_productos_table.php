<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->string('nombre', 120);
            $table->string('codigo', 40)->unique();
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('stock_total')->default(0);
            $table->unsignedInteger('en_reparacion')->default(0);
            $table->unsignedInteger('fuera_servicio')->default(0);
            $table->timestamps();

            $table->index('nombre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
