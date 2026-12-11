<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    protected $table = 'reservas';
    protected $primaryKey = 'idReserva';
    protected $fillable = ['idUsuario', 'idLibro', 'estado'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'idUsuario', 'idUsr');
    }

    public function libro()
    {
        return $this->belongsTo(Libro::class, 'idLibro', 'isbn');
    }
}
