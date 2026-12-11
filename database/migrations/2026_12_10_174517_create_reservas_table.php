<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id('idReserva');
            $table->unsignedBigInteger('idUsuario');
            $table->string('idLibro'); // Relacionado con libro.isbn
            $table->enum('estado', ['pendiente', 'notificada', 'completada', 'cancelada'])->default('pendiente');
            $table->timestamps();

            $table->foreign('idUsuario')->references('idUsr')->on('usuario')->onDelete('cascade');
            $table->index('idLibro');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
