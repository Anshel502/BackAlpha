<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Bitacora extends Model
{
    protected $table = 'bitacoras';
    protected $primaryKey = 'idBitacora';

    protected $fillable = [
        'idUsuario',
        'usuario_nombre',
        'accion',
        'modulo',
        'registro_id',
        'detalle',
        'ip',
    ];

    public static function registrar(string $accion, string $modulo, ?string $registroId, string $detalle): void
    {
        try {
            $user = Auth::user();
            $nombre = $user
                ? trim("{$user->nombreUsr} {$user->apellidoP} ({$user->correoUsr})")
                : 'Sistema';

            self::create([
                'idUsuario'      => $user?->idUsr,
                'usuario_nombre' => $nombre,
                'accion'         => $accion,
                'modulo'         => $modulo,
                'registro_id'    => $registroId,
                'detalle'        => $detalle,
                'ip'             => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Error al registrar bitácora: ' . $e->getMessage());
        }
    }
}
