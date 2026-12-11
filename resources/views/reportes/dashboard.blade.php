<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { color: #1e3a8a; border-bottom: 2px solid #1e3a8a; padding-bottom: 5px; }
        h2 { color: #334155; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; }
    </style>
</head>
<body>
    <h1>Alpha System — Reporte Estadístico</h1>
    <p>Generado el: {{ now()->format('d/m/Y H:i') }}</p>

    <h2>1. Préstamos por Mes</h2>
    <table>
        <thead><tr><th>Mes</th><th>Total de Préstamos</th></tr></thead>
        <tbody>
            @foreach($prestamosPorMes as $m)
                <tr><td>{{ $m->mes }}</td><td>{{ $m->total }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>2. Libros Más Prestados</h2>
    <table>
        <thead><tr><th>ISBN</th><th>Título</th><th>Autor</th><th>Préstamos</th></tr></thead>
        <tbody>
            @foreach($librosMasPrestados as $l)
                <tr><td>{{ $l->isbn }}</td><td>{{ $l->titulo }}</td><td>{{ $l->autor }}</td><td>{{ $l->total_prestamos }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>3. Usuarios con Más Multas</h2>
    <table>
        <thead><tr><th>Usuario</th><th>Correo</th><th>Multas</th><th>Monto Total</th></tr></thead>
        <tbody>
            @foreach($usuariosConMasMultas as $u)
                <tr><td>{{ $u->nombre }}</td><td>{{ $u->correoUsr }}</td><td>{{ $u->cantidad_multas }}</td><td>${{ number_format($u->total_multa, 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
