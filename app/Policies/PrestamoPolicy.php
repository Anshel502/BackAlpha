<?php

namespace App\Policies;

use App\Models\Usuario;
use App\Models\Prestamo;

class PrestamoPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return $user->esBibliotecario() || $user->esUsuario();
    }

    public function view(Usuario $user, Prestamo $prestamo): bool
    {
        return $user->esBibliotecario() || $prestamo->idUsuario === $user->idUsr;
    }

    public function create(Usuario $user): bool
    {
        return $user->esBibliotecario();
    }

    public function update(Usuario $user, Prestamo $prestamo): bool
    {
        return $user->esBibliotecario();
    }

    public function delete(Usuario $user, Prestamo $prestamo): bool
    {
        return $user->esBibliotecario();
    }
}
