<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Reserva;
use App\Models\Libro;
use App\Models\Notificacion;

class ReservaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Reserva::with(['usuario:idUsr,nombreUsr,apellidoP,correoUsr', 'libro:isbn,titulo,autor,fotoUsr,cantidad']);

        if (!$user->esBibliotecario()) {
            $query->where('idUsuario', $user->idUsr);
        }

        return response()->json(['estatus' => 1, 'data' => $query->latest()->get()]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'idLibro' => 'required|exists:libro,isbn',
        ]);

        if ($validator->fails()) {
            return response()->json(['estatus' => 0, 'mensaje' => $validator->errors()], 422);
        }

        $user = $request->user();
        $libro = Libro::findOrFail($request->idLibro);

        if ($libro->cantidad > 0) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'El libro tiene ejemplares disponibles; puedes solicitar préstamo directamente.'
            ], 422);
        }

        $yaReservado = Reserva::where('idUsuario', $user->idUsr)
            ->where('idLibro', $libro->isbn)
            ->whereIn('estado', ['pendiente', 'notificada'])
            ->exists();

        if ($yaReservado) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Ya tienes una reserva activa para este libro.'], 422);
        }

        $reserva = Reserva::create([
            'idUsuario' => $user->idUsr,
            'idLibro'   => $libro->isbn,
            'estado'    => 'pendiente',
        ]);

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Libro apartado. Te notificaremos en cuanto sea devuelto.',
            'data'    => $reserva
        ]);
    }

    public function cancelar(Request $request, $id)
    {
        $reserva = Reserva::findOrFail($id);
        if (!$request->user()->esBibliotecario() && $reserva->idUsuario !== $request->user()->idUsr) {
            return response()->json(['estatus' => 0, 'mensaje' => 'No autorizado'], 403);
        }

        $reserva->update(['estado' => 'cancelada']);
        return response()->json(['estatus' => 1, 'mensaje' => 'Reserva cancelada']);
    }

    public function misNotificaciones(Request $request)
    {
        $notifs = Notificacion::where('idUsuario', $request->user()->idUsr)
            ->latest()
            ->get();

        return response()->json(['estatus' => 1, 'data' => $notifs]);
    }

    public function marcarLeida(Request $request, $id)
    {
        $notif = Notificacion::where('idUsuario', $request->user()->idUsr)->findOrFail($id);
        $notif->update(['leida' => true]);
        return response()->json(['estatus' => 1, 'mensaje' => 'Notificación marcada como leída']);
    }
}
