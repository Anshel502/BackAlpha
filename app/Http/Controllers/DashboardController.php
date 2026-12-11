<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Prestamo;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    private function obtenerDatos()
    {
        $prestamosPorMes = Prestamo::selectRaw("DATE_FORMAT(fechaPrestamo, '%Y-%m') as mes, COUNT(*) as total")
            ->groupBy('mes')
            ->orderBy('mes', 'asc')
            ->get();

        $librosMasPrestados = Prestamo::join('libro', 'prestamo.idLibro', '=', 'libro.isbn')
            ->select('libro.isbn', 'libro.titulo', 'libro.autor', DB::raw('COUNT(*) as total_prestamos'))
            ->groupBy('libro.isbn', 'libro.titulo', 'libro.autor')
            ->orderByDesc('total_prestamos')
            ->limit(10)
            ->get();

        $usuariosConMasMultas = Prestamo::join('usuario', 'prestamo.idUsuario', '=', 'usuario.idUsr')
            ->where('prestamo.multa', '>', 0)
            ->select(
                'usuario.idUsr',
                DB::raw("CONCAT(usuario.nombreUsr, ' ', usuario.apellidoP) as nombre"),
                'usuario.correoUsr',
                DB::raw('COUNT(*) as cantidad_multas'),
                DB::raw('SUM(prestamo.multa) as total_multa')
            )
            ->groupBy('usuario.idUsr', 'usuario.nombreUsr', 'usuario.apellidoP', 'usuario.correoUsr')
            ->orderByDesc('total_multa')
            ->limit(10)
            ->get();

        return compact('prestamosPorMes', 'librosMasPrestados', 'usuariosConMasMultas');
    }

    public function index()
    {
        return response()->json([
            'estatus' => 1,
            'data'    => $this->obtenerDatos()
        ]);
    }

    public function exportExcel()
    {
        $datos = $this->obtenerDatos();
        $filename = 'reporte_estadisticas_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($datos) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 para Excel

            fputcsv($file, ['REPORTE ESTADISTICO ALPHA SYSTEM']);
            fputcsv($file, []);
            fputcsv($file, ['--- PRESTAMOS POR MES ---']);
            fputcsv($file, ['Mes', 'Total Prestamos']);
            foreach ($datos['prestamosPorMes'] as $row) {
                fputcsv($file, [$row->mes, $row->total]);
            }

            fputcsv($file, []);
            fputcsv($file, ['--- LIBROS MAS PRESTADOS ---']);
            fputcsv($file, ['ISBN', 'Titulo', 'Autor', 'Total Prestamos']);
            foreach ($datos['librosMasPrestados'] as $row) {
                fputcsv($file, [$row->isbn, $row->titulo, $row->autor, $row->total_prestamos]);
            }

            fputcsv($file, []);
            fputcsv($file, ['--- USUARIOS CON MAS MULTAS ---']);
            fputcsv($file, ['ID Usuario', 'Nombre', 'Correo', 'Multas', 'Monto Total ($)']);
            foreach ($datos['usuariosConMasMultas'] as $row) {
                fputcsv($file, [$row->idUsr, $row->nombre, $row->correoUsr, $row->cantidad_multas, $row->total_multa]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf()
    {
        $datos = $this->obtenerDatos();
        $pdf = Pdf::loadView('reportes.dashboard', $datos);
        return $pdf->download('reporte_estadisticas_' . now()->format('Ymd_His') . '.pdf');
    }
}
