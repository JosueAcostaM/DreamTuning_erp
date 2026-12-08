<?php

use App\Http\Controllers\ProductoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Al arrancar: sin sesión -> login, con sesión -> dashboard
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
        Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    // Inventario: rutas -> ProductoController -> vistas Blade (resources/views/productos)
    Route::resource('productos', ProductoController::class)->except('show');
});

require __DIR__.'/settings.php';
