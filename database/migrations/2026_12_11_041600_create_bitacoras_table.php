<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacoras', function (Blueprint $table) {
            $table->id('idBitacora');
            $table->unsignedBigInteger('idUsuario')->nullable();
            $table->string('usuario_nombre', 180)->default('Sistema');
            $table->string('accion', 50);       // CREAR, EDITAR, ELIMINAR, DEVOLUCION, COBRO_MULTA
            $table->string('modulo', 60);       // Libro, Usuario, Préstamo, Multa
            $table->string('registro_id', 100)->nullable();
            $table->text('detalle');
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->foreign('idUsuario')->references('idUsr')->on('usuario')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacoras');
    }
};
