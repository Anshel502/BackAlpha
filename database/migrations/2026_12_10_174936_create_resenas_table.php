<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('resenas', function (Blueprint $table) {
            $table->id('idResena');
            $table->unsignedBigInteger('idUsuario');
            $table->string('idLibro'); // Relacionado con libro.isbn
            $table->unsignedTinyInteger('calificacion'); // 1 a 5 estrellas
            $table->text('comentario');
            $table->timestamps();

            $table->foreign('idUsuario')->references('idUsr')->on('usuario')->onDelete('cascade');
            $table->unique(['idUsuario', 'idLibro']); // Una reseña editable por usuario/libro
            $table->index('idLibro');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resenas');
    }
};
