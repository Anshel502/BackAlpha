<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Resena;
use App\Models\Libro;
use App\Models\Prestamo;

class ResenaController extends Controller
{
    // Lista reseñas de un libro + promedio de estrellas
    public function indexPorLibro($isbn)
    {
        $libro = Libro::findOrFail($isbn);
        $resenas = Resena::with('usuario:idUsr,nombreUsr,apellidoP,fotoUsr')
            ->where('idLibro', $isbn)
            ->latest()
            ->get();

        $promedio = round($resenas->avg('calificacion') ?? 0, 1);

        return response()->json([
            'estatus'  => 1,
            'libro'    => $libro->titulo,
            'promedio' => $promedio,
            'total'    => $resenas->count(),
            'data'     => $resenas
        ]);
    }

    // Crear o actualizar reseña y calificación (1 a 5)
    public function store(Request $request, $isbn)
    {
        Libro::findOrFail($isbn);

        $validator = Validator::make($request->all(), [
            'calificacion' => 'required|integer|min:1|max:5',
            'comentario'   => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['estatus' => 0, 'mensaje' => $validator->errors()], 422);
        }

        $resena = Resena::updateOrCreate(
            [
                'idUsuario' => $request->user()->idUsr,
                'idLibro'   => $isbn,
            ],
            [
                'calificacion' => $request->calificacion,
                'comentario'   => $request->comentario,
            ]
        );

        return response()->json([
            'estatus' => 1,
            'mensaje' => 'Reseña guardada correctamente',
            'data'    => $resena->load('usuario:idUsr,nombreUsr,apellidoP,fotoUsr')
        ]);
    }

    // Eliminar reseña propia (o bibliotecario)
    public function destroy(Request $request, $idResena)
    {
        $resena = Resena::findOrFail($idResena);
        $user = $request->user();

        if (!$user->esBibliotecario() && $resena->idUsuario !== $user->idUsr) {
            return response()->json(['estatus' => 0, 'mensaje' => 'No autorizado'], 403);
        }

        $resena->delete();
        return response()->json(['estatus' => 1, 'mensaje' => 'Reseña eliminada']);
    }

    // Historial de préstamos del usuario autenticado + su reseña en cada libro
    public function miHistorial(Request $request)
    {
        $userId = $request->user()->idUsr;

        $historial = Prestamo::with('libro:isbn,titulo,autor,editorial,anioPubli,fotoUsr')
            ->where('idUsuario', $userId)
            ->orderByDesc('fechaPrestamo')
            ->get();

        $misResenas = Resena::where('idUsuario', $userId)->get()->keyBy('idLibro');

        $historial->transform(function ($prestamo) use ($misResenas) {
            $prestamo->mi_resena = $misResenas->get($prestamo->idLibro);
            return $prestamo;
        });

        return response()->json([
            'estatus' => 1,
            'data'    => $historial
        ]);
    }
}
