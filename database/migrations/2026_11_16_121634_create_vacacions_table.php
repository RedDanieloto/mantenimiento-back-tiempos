<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vacacions', function (Blueprint $table) {
            $table->id();
            // La tabla users usa 'employee_number' como llave primaria, no 'id'
            $table->unsignedBigInteger('employee_number');
            $table->foreign('employee_number')
                ->references('employee_number')
                ->on('users')
                ->onDelete('cascade');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('motivo')->nullable();
            $table->string('autorizadas_por')->nullable();
            $table->enum('estado', ['pendiente', 'autorizada', 'rechazada'])->default('pendiente');
            $table->timestamps();

            $table->index(['fecha_inicio', 'fecha_fin']);
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vacacions');
    }
};
