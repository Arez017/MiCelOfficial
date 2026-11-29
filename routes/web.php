<?php

use App\Http\Controllers\FotoController;
use Illuminate\Support\Facades\Route;

// Se entrega el panel directamente (sin redirect): un redirect arma la URL con el
// host interno (micel.test) y rompe el acceso desde un túnel o un dominio externo.
Route::get('/', function () {
    return response()->file(public_path('index.html'));
});

// Fotos de stock, historial y perfil (desde la base de datos; ver FotosPublicas)
Route::get('/fotos/{ruta}', [FotoController::class, 'mostrar'])->where('ruta', '.*')->name('fotos.mostrar');
