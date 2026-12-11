<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resena extends Model
{
    protected $table = 'resenas';
    protected $primaryKey = 'idResena';
    protected $fillable = ['idUsuario', 'idLibro', 'calificacion', 'comentario'];
    protected $casts = ['calificacion' => 'integer'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'idUsuario', 'idUsr');
    }

    public function libro()
    {
        return $this->belongsTo(Libro::class, 'idLibro', 'isbn');
    }
}
