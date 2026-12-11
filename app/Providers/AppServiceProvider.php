<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Policies\LibroPolicy;
use App\Policies\PrestamoPolicy;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Libro::class, LibroPolicy::class);
        Gate::policy(Prestamo::class, PrestamoPolicy::class);
    }
}
