<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    //RUTA para el inventario 
    Route::livewire('inventario', 'pages::inventario.productos')->name('inventario.productos');
});

require __DIR__.'/settings.php';
