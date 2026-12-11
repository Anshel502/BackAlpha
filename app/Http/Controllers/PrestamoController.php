<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\EstadoLibro;
use App\Models\Libro;
use App\Models\Notificacion;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PrestamoController extends Controller
{
    public function index()
    {
        $data = Prestamo::with([
            'usuario:idUsr,nombreUsr,apellidoP,correoUsr,fotoUsr',
            'libro:isbn,titulo,fotoUsr'
        ])->get();

        foreach ($data as $p) {
            $p->multa = $this->calcularMulta($p);
        }

        return response()->json(['estatus' => 1, 'data' => $data]);
    }

    public function show($id)
    {
        $p = Prestamo::with(['usuario', 'libro'])->find($id);

        if (!$p) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Préstamo no encontrado']);
        }

        $multa = $this->calcularMulta($p);

        return response()->json([
            'estatus' => 1,
            'data' => [
                'idPrestamo'    => $p->idPrestamo,
                'usuario'       => $p->usuario,
                'libro'         => $p->libro,
                'fechaPrestamo' => $p->fechaPrestamo,
                'fechaEntrega'  => $p->fechaEntrega,
                'devuelto'      => $p->devuelto,
                'multa'         => $multa
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'idUsuario'     => 'required|exists:usuario,idUsr',
            'idLibro'       => 'required|exists:libro,isbn',
            'fechaPrestamo' => 'required|date',
            'fechaEntrega'  => 'required|date|after_or_equal:fechaPrestamo',
        ]);

        if ($validator->fails()) {
            return response()->json(['estatus' => 0, 'mensaje' => $validator->errors()]);
        }

        $usuario = Usuario::find($request->idUsuario);
        if (!$usuario || $usuario->idEstadoUsr !== 1) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Usuario no activo.'], 422);
        }

        $libro = Libro::find($request->idLibro);
        $idDisponible = EstadoLibro::where('estadoLibro', 'Disponible')->value('idEstadoU');

        if (!$libro || $libro->idEstadoLibro != $idDisponible || $libro->cantidad <= 0) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Libro no disponible.'], 422);
        }

        if (Prestamo::where([
            ['idUsuario', $request->idUsuario],
            ['idLibro', $request->idLibro],
            ['devuelto', false]
        ])->exists()) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Ya tiene este libro sin devolver.'], 422);
        }

        $prestamo = Prestamo::create([
            'idUsuario'     => $request->idUsuario,
            'idLibro'       => $request->idLibro,
            'fechaPrestamo' => $request->fechaPrestamo,
            'fechaEntrega'  => $request->fechaEntrega,
            'multa'         => 0,
            'devuelto'      => false,
        ]);

        $libro->decrement('cantidad');

        $nuevoEstado = $libro->cantidad > 0
            ? $idDisponible
            : EstadoLibro::where('estadoLibro', 'Prestado')->value('idEstadoU');

        $libro->update(['idEstadoLibro' => $nuevoEstado]);

        Bitacora::registrar(
            'CREAR',
            'Préstamo',
            (string) $prestamo->idPrestamo,
            "Registró préstamo #{$prestamo->idPrestamo} del libro \"{$libro->titulo}\" (ISBN: {$prestamo->idLibro}) al usuario {$usuario->nombreUsr} {$usuario->apellidoP} (ID: {$prestamo->idUsuario})"
        );

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Préstamo registrado y stock actualizado',
            'data'    => $prestamo
        ]);
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'       => 'required|exists:prestamo,idPrestamo',
            'multa'    => 'nullable|numeric|min:0',
            'devuelto' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['estatus' => 0, 'mensaje' => $validator->errors()]);
        }

        $p = Prestamo::find($request->id);
        $devolviendo = $request->filled('devuelto') && $request->devuelto && !$p->devuelto;

        if ($devolviendo) {
            $multa = $this->calcularMulta($p);
            if ($multa > 0) {
                return response()->json(['estatus' => 0, 'mensaje' => 'No se puede devolver con multa activa.']);
            }

            $p->multa = 0;
            $p->devuelto = true;
            $p->save();
            $this->incrementarStockYActualizarEstado($p->idLibro);

            Bitacora::registrar(
                'DEVOLUCION',
                'Préstamo',
                (string) $p->idPrestamo,
                "Registró devolución del préstamo #{$p->idPrestamo} (Libro ISBN: {$p->idLibro}, Usuario ID: {$p->idUsuario})"
            );
        } else {
            $p->update($request->only(['multa', 'devuelto']));

            Bitacora::registrar(
                'EDITAR',
                'Préstamo',
                (string) $p->idPrestamo,
                "Editó el préstamo #{$p->idPrestamo} (Libro ISBN: {$p->idLibro}, Usuario ID: {$p->idUsuario})"
            );
        }

        return response()->json(['estatus' => 1, 'mensaje' => 'Préstamo actualizado']);
    }

    public function pagarMulta($id)
    {
        $prestamo = Prestamo::find($id);

        if (!$prestamo) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Préstamo no encontrado']);
        }

        if ($prestamo->devuelto) {
            return response()->json(['estatus' => 0, 'mensaje' => 'El préstamo ya fue devuelto.']);
        }

        $this->calcularMulta($prestamo);

        if ($prestamo->multa <= 0) {
            return response()->json(['estatus' => 0, 'mensaje' => 'No hay multa pendiente.']);
        }

        $montoCobrado = $prestamo->multa;

        $prestamo->multa = 0;
        $prestamo->devuelto = true;
        $prestamo->save();

        $this->incrementarStockYActualizarEstado($prestamo->idLibro);

        Bitacora::registrar(
            'COBRO_MULTA',
            'Multa',
            (string) $prestamo->idPrestamo,
            "Cobró multa de \${$montoCobrado} MXN del préstamo #{$prestamo->idPrestamo} (Libro ISBN: {$prestamo->idLibro}, Usuario ID: {$prestamo->idUsuario})"
        );

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Multa pagada y préstamo cerrado correctamente.',
            'data'    => $prestamo
        ]);
    }

    public function destroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:prestamo,idPrestamo'
        ]);

        if ($validator->fails()) {
            return response()->json(['estatus' => 0, 'mensaje' => $validator->errors()]);
        }

        $prestamo = Prestamo::find($request->id);
        Prestamo::destroy($request->id);

        Bitacora::registrar(
            'ELIMINAR',
            'Préstamo',
            (string) $request->id,
            "Eliminó el préstamo #{$request->id}" . ($prestamo ? " (Libro ISBN: {$prestamo->idLibro}, Usuario ID: {$prestamo->idUsuario})" : '')
        );

        return response()->json(['estatus' => 1, 'mensaje' => 'Préstamo eliminado']);
    }

    private function calcularMulta(Prestamo $p)
    {
        $fechaEntrega = Carbon::parse($p->fechaEntrega);
        $fechaDevolucion = $p->devuelto
            ? Carbon::parse($p->updated_at)
            : now();

        $diasRetraso = $fechaEntrega->diffInDays($fechaDevolucion, false);
        $multa = max(0, $diasRetraso * 10);

        if (!$p->devuelto) {
            $p->multa = $multa;
            $p->save();
        }

        return $multa;
    }

    public function metrics()
    {
        $totalUsuarios = Usuario::count();
        $totalLibrosDisponibles = Libro::sum('cantidad');
        $totalLibrosPrestados = Prestamo::where('devuelto', 0)->count();
        $totalDeudas = Prestamo::where('multa', '>', 0)->count();

        return response()->json([
            'estatus' => 1,
            'data' => compact(
                'totalUsuarios',
                'totalLibrosDisponibles',
                'totalLibrosPrestados',
                'totalDeudas'
            )
        ]);
    }

    public function marcarDevuelto($id)
    {
        $p = Prestamo::find($id);
        if (!$p) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Préstamo no encontrado'], 404);
        }
        if ($p->devuelto) {
            return response()->json(['estatus' => 0, 'mensaje' => 'El préstamo ya fue devuelto.'], 422);
        }

        $multa = $this->calcularMulta($p);
        if ($multa > 0) {
            return response()->json(['estatus' => 0, 'mensaje' => 'No se puede devolver con multa activa ($' . $multa . ').'], 422);
        }

        $p->multa = 0;
        $p->devuelto = true;
        $p->save();

        $this->incrementarStockYActualizarEstado($p->idLibro);

        Bitacora::registrar(
            'DEVOLUCION',
            'Préstamo',
            (string) $p->idPrestamo,
            "Registró devolución del préstamo #{$p->idPrestamo} (Libro ISBN: {$p->idLibro}, Usuario ID: {$p->idUsuario})"
        );

        return response()->json(['estatus' => 1, 'mensaje' => 'Libro devuelto correctamente']);
    }

    private function incrementarStockYActualizarEstado($idLibro)
    {
        $libro = Libro::find($idLibro);
        if (!$libro) return;

        $reservaPendiente = Reserva::where('idLibro', $idLibro)
            ->where('estado', 'pendiente')
            ->orderBy('created_at', 'asc')
            ->first();

        if ($reservaPendiente) {
            $reservaPendiente->update(['estado' => 'notificada']);

            Notificacion::create([
                'idUsuario' => $reservaPendiente->idUsuario,
                'titulo'    => 'Libro apartado disponible',
                'mensaje'   => "El libro \"{$libro->titulo}\" (ISBN: {$libro->isbn}) ya fue devuelto y está listo para ti.",
                'leida'     => false,
            ]);

            $idReservado = EstadoLibro::where('estadoLibro', 'Reservado')->value('idEstadoU');
            if ($idReservado) {
                $libro->update(['idEstadoLibro' => $idReservado]);
            }
            return;
        }

        $libro->increment('cantidad');

        if ($libro->cantidad > 0) {
            $idDisp = EstadoLibro::where('estadoLibro', 'Disponible')->value('idEstadoU');
            if ($idDisp) {
                $libro->update(['idEstadoLibro' => $idDisp]);
            }
        }
    }
}
