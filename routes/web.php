<?php

use Illuminate\Support\Facades\Route;
use App\Http\Livewire\TablesMap;
use App\Http\Livewire\Pos;
use App\Http\Controllers\OrderReceiptController;
use App\Http\Controllers\ProfileController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Rutas web para el POS de restaurante. Requieren autenticación (Breeze).
|
*/

// Inicio: redirige al mapa de mesas (tras login esto es lo útil)
Route::get('/', fn() => redirect()->route('tables.map'));

// (Opcional) Dashboard que trae Breeze; déjalo si lo usas.
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Rutas protegidas por login
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/products', \App\Http\Livewire\AdminProducts::class)->name('admin.products');

    // Mapa de Mesas (Livewire)
    Route::get('/mesas', TablesMap::class)->name('tables.map');

    // POS (Livewire) — acepta ?table_id=1
    Route::get('/pos', Pos::class)->name('pos');

    // Recibo PDF para cliente
    Route::get('/orders/{order}/receipt', [OrderReceiptController::class, 'pdf'])
        ->name('orders.receipt');

    // Ticket de cocina (si implementaste el punto 13)
    Route::get('/orders/{order}/kitchen-ticket', [OrderReceiptController::class, 'kitchen'])
        ->name('orders.kitchen');

    // Perfil de usuario (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Rutas de autenticación generadas por Breeze (/login, /register, etc.)
require __DIR__ . '/auth.php';
