<?php

namespace App\Policies;

use App\Models\Usuario;
use App\Models\Libro;

class LibroPolicy
{
    public function viewAny(Usuario $user): bool { return true; }
    public function view(Usuario $user, Libro $libro): bool { return true; }
    public function create(Usuario $user): bool { return $user->esBibliotecario(); }
    public function update(Usuario $user, Libro $libro): bool { return $user->esBibliotecario(); }
    public function delete(Usuario $user, Libro $libro): bool { return $user->esBibliotecario(); }
}
