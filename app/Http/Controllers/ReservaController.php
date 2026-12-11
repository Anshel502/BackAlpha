<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Libro;
use App\Models\Notificacion;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReservaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Reserva::with([
            'usuario:idUsr,nombreUsr,apellidoP,correoUsr',
            'libro:isbn,titulo,autor,fotoUsr,cantidad',
        ])->orderByDesc('created_at');

        if (!$user->esBibliotecario()) {
            $query->where('idUsuario', $user->idUsr);
        }

        return response()->json([
            'estatus' => 1,
            'data'    => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'idLibro' => 'required|string|exists:libro,isbn',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'El libro seleccionado no es válido.',
            ], 422);
        }

        $user = $request->user();
        $libro = Libro::find($request->idLibro);

        if (!$libro) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'Libro no encontrado.',
            ], 404);
        }

        if ((int) $libro->cantidad > 0) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'Este libro aún tiene ejemplares disponibles en biblioteca.',
            ], 422);
        }

        $yaReservado = Reserva::where('idUsuario', $user->idUsr)
            ->where('idLibro', $libro->isbn)
            ->whereIn('estado', ['pendiente', 'notificada'])
            ->exists();

        if ($yaReservado) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'Ya tienes una reserva activa para este libro.',
            ], 422);
        }

        $reserva = Reserva::create([
            'idUsuario' => $user->idUsr,
            'idLibro'   => $libro->isbn,
            'estado'    => 'pendiente',
        ]);

        Bitacora::registrar(
            'CREAR',
            'Reserva',
            (string) $reserva->idReserva,
            "Apartó el libro agotado \"{$libro->titulo}\" (ISBN: {$libro->isbn})"
        );

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Libro apartado correctamente. Te notificaremos cuando sea devuelto.',
            'data'    => $reserva,
        ], 201);
    }

    public function cancelar(Request $request, $id)
    {
        $reserva = Reserva::find($id);

        if (!$reserva) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'Reserva no encontrada.',
            ], 404);
        }

        $user = $request->user();
        if ((int) $reserva->idUsuario !== (int) $user->idUsr && !$user->esBibliotecario()) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'No autorizado para cancelar esta reserva.',
            ], 403);
        }

        $reserva->update(['estado' => 'cancelada']);

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Reserva cancelada correctamente.',
        ]);
    }

    public function misNotificaciones(Request $request)
    {
        $notificaciones = Notificacion::where('idUsuario', $request->user()->idUsr)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'estatus' => 1,
            'data'    => $notificaciones,
        ]);
    }

    public function marcarLeida(Request $request, $id)
    {
        $notificacion = Notificacion::where('idNotificacion', $id)
            ->where('idUsuario', $request->user()->idUsr)
            ->first();

        if (!$notificacion) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'Notificación no encontrada.',
            ], 404);
        }

        $notificacion->update(['leida' => true]);

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Notificación marcada como leída.',
        ]);
    }
}
