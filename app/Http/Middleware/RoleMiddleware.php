<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (!$user || !in_array($user->rol_nombre, $roles, true)) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'Acceso denegado. Se requiere rol: ' . implode(' o ', $roles)
            ], 403);
        }

        return $next($request);
    }
}
