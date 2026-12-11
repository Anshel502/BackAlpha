<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\{
    AuthController,
    PaisController,
    EstadoController,
    MunicipioController,
    CiudadController,
    TipoUsuarioController,
    EstadoUsuarioController,
    UsuarioController,
    EstadoLibroController,
    GeneroController,
    LibroController,
    PrestamoController,
    GeminiController,
    ReservaController,
    DashboardController,
    ResenaController,
    BitacoraController
};
use App\Http\Controllers\api\{
    SinopsisController,
    LibroRecomendacionController
};
use App\Http\Controllers\Api\{
    LibroInfoController,
    BibliotecaController
};
use App\Http\Middleware\EnsureRecoClientId;

// Única ruta pública de acceso
Route::post('/login', [AuthController::class, 'login']);

// Todas las demás rutas protegidas con Sanctum
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/debug-user', function (Request $request) {
        return response()->json([
            'user'  => $request->user()->append('rol_nombre'),
            'check' => Auth::check()
        ]);
    });


    Route::middleware('rol:bibliotecario,usuario,lector')->group(function () {
        // Consulta de catálogo y detalles
        Route::get('/libros', [LibroController::class, 'index']);
        Route::get('/libros/titulos', [LibroController::class, 'indexTitles']);
        Route::get('/libros/{isbn}', [LibroController::class, 'show']);
        Route::get('/libro/info', [LibroInfoController::class, 'obtenerInfo']);
        Route::get('/libro/info-completo', [LibroInfoController::class, 'infoCompleto']);
        Route::get('/generos', [GeneroController::class, 'index']);
        Route::get('/estados-libro', [EstadoLibroController::class, 'index']);
        Route::get('/bibliotecas', [BibliotecaController::class, 'index']);
        Route::get('/bibliotecas/{id}', [BibliotecaController::class, 'show'])->whereNumber('id');
        Route::get('/bibliotecas/slug/{slug}', [BibliotecaController::class, 'showBySlug']);
        Route::get('/bitacora', [BitacoraController::class, 'index']);


        // Ver reseñas de libros
        Route::get('/libros/{isbn}/resenas', [ResenaController::class, 'indexPorLibro']);

        // Recomendaciones IA
        Route::middleware([EnsureRecoClientId::class])->group(function () {
            Route::post('/libros/recomendar', [LibroRecomendacionController::class, 'recomendar']);
            Route::post('/libros/by-isbns', [LibroRecomendacionController::class, 'byIsbns']);
            Route::get('/libros/recomendar/historial', [LibroRecomendacionController::class, 'historial']);
            Route::delete('/libros/recomendar/historial', [LibroRecomendacionController::class, 'limpiarHistorial']);
        });
    });

    // =========================================================================
    // 2. BIBLIOTECARIO Y USUARIO (Reservas, Notificaciones, Historial y Reseñas)
    // =========================================================================
    Route::middleware('rol:bibliotecario,usuario')->group(function () {
        // Reservas y notificaciones
        Route::get('/reservas', [ReservaController::class, 'index']);
        Route::post('/reservas', [ReservaController::class, 'store']);
        Route::put('/reservas/{id}/cancelar', [ReservaController::class, 'cancelar']);
        Route::get('/notificaciones', [ReservaController::class, 'misNotificaciones']);
        Route::put('/notificaciones/{id}/leer', [ReservaController::class, 'marcarLeida']);

        // Historial y reseñas (Yael)
        Route::get('/mi-historial', [ResenaController::class, 'miHistorial']);
        Route::post('/libros/{isbn}/resenas', [ResenaController::class, 'store']);
        Route::delete('/resenas/{idResena}', [ResenaController::class, 'destroy']);

        // Consulta propia de préstamos
        Route::get('/prestamos', [PrestamoController::class, 'index']);
        Route::get('/prestamos/{id}', [PrestamoController::class, 'show'])->whereNumber('id');
    });

    // =========================================================================
    // 3. SOLO BIBLIOTECARIO (CRUD completo, Préstamos, Multas, Dashboard, Catálogos)
    // =========================================================================
    Route::middleware('rol:bibliotecario')->group(function () {
        // Dashboard y Exportación PDF / Excel
        Route::get('/dashboard/estadisticas', [DashboardController::class, 'index']);
        Route::get('/dashboard/exportar-excel', [DashboardController::class, 'exportExcel']);
        Route::get('/dashboard/exportar-pdf', [DashboardController::class, 'exportPdf']);
        Route::get('/prestamos/metrics', [PrestamoController::class, 'metrics']);

        // Administración de Libros
        Route::post('/libros', [LibroController::class, 'store']);
        Route::put('/libros/{isbn}', [LibroController::class, 'update']);
        Route::delete('/libros', [LibroController::class, 'destroy']);
        Route::put('/libros/restaurar', [LibroController::class, 'restaurarLibro']);
        Route::put('/libros/eliminar-virtual', [LibroController::class, 'eliminarVirtualmente']);
        Route::post('/gemini-sinopsis', [GeminiController::class, 'generarSinopsis']);
        Route::post('/generar-sinopsis', [SinopsisController::class, 'generar']);

        // Administración de Préstamos y Multas
        Route::post('/prestamos', [PrestamoController::class, 'store']);
        Route::put('/prestamos', [PrestamoController::class, 'update']);
        Route::delete('/prestamos', [PrestamoController::class, 'destroy']);
        Route::put('/prestamo/devolver/{id}', [PrestamoController::class, 'marcarDevuelto']);
        Route::put('/prestamo/{id}/pagar-multa', [PrestamoController::class, 'pagarMulta']);

        // Administración de Usuarios
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::get('/usuarios/nombres', [UsuarioController::class, 'indexNames']);
        Route::get('/usuarios/{id}', [UsuarioController::class, 'show']);
        Route::get('/usuarios/correo/{correo}', [UsuarioController::class, 'getByCorreo']);
        Route::post('/usuarios', [UsuarioController::class, 'store']);
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update']);
        Route::delete('/usuarios', [UsuarioController::class, 'destroy']);
        Route::put('/usuario/{id}/reactivar', [AuthController::class, 'reactivarCuenta'])->whereNumber('id');

        // Bibliotecas y Catálogos auxiliares
        Route::prefix('bibliotecas')->group(function () {
            Route::post('/', [BibliotecaController::class, 'store']);
            Route::put('/{id}', [BibliotecaController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [BibliotecaController::class, 'destroy'])->whereNumber('id');
            Route::put('/{id}/tema', [BibliotecaController::class, 'updateTema'])->whereNumber('id');
            Route::post('/{id}/logo', [BibliotecaController::class, 'uploadLogo'])->whereNumber('id');
            Route::post('/{id}/icon', [BibliotecaController::class, 'uploadIcon'])->whereNumber('id');
        });

        Route::apiResource('/paises', PaisController::class);
        Route::apiResource('/estados', EstadoController::class);
        Route::apiResource('/municipios', MunicipioController::class);
        Route::apiResource('/ciudades', CiudadController::class);
        Route::apiResource('/generos', GeneroController::class)->except(['index']);
        Route::apiResource('/estados-usuario', EstadoUsuarioController::class);
        Route::apiResource('/tipos-usuario', TipoUsuarioController::class);
        Route::apiResource('/estados-libro', EstadoLibroController::class)->except(['index']);
    });
});
