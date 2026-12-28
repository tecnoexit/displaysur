<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 32)->unique();
            $table->string('cliente', 160);
            $table->string('evento', 160)->nullable();
            $table->string('lugar', 160)->nullable();
            $table->string('contacto', 160)->nullable();
            $table->text('notas')->nullable();
            $table->date('fecha_salida');
            $table->date('fecha_devolucion');
            $table->string('estado', 30)->default('borrador');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estado', 'fecha_salida', 'fecha_devolucion']);
            $table->index('cliente');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
