<?php

use Illuminate\Support\Facades\Route;
use App\Http\Livewire\TablesMap;
use App\Http\Livewire\Pos;
use App\Http\Livewire\AdminProducts;
use App\Http\Livewire\AdminTables;
use App\Http\Controllers\OrderReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Livewire\AdminDailyReport;
use App\Http\Livewire\AdminUsers;

Route::get('/', fn() => redirect()->route('tables.map'));

// Dashboard → redirige al mapa de mesas
Route::get('/dashboard', fn() => redirect()->route('tables.map'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/**
 * Operación (mesas, POS, tickets/recibos)
 * Visible para empleados y admins operativos
 */
Route::middleware(['auth', 'role:mesero|cajero|admin|super-admin'])->group(function () {
    Route::get('/mesas', TablesMap::class)->name('tables.map');
    Route::get('/pos', Pos::class)->name('pos'); // ?table_id=1
    Route::get('/orders/{order}/receipt', [OrderReceiptController::class, 'pdf'])->name('orders.receipt');
    Route::get('/orders/{order}/kitchen-ticket', [OrderReceiptController::class, 'kitchen'])->name('orders.kitchen');
});

/**
 * Admin (solo super admin)
 */
Route::middleware(['auth', 'role:super-admin'])->group(function () {
    Route::get('/admin/products', AdminProducts::class)->name('admin.products');
    Route::get('/admin/tables', AdminTables::class)->name('admin.tables');
    Route::get('/admin/reports/daily', AdminDailyReport::class)->name('admin.reports.daily');
    Route::get('/admin/users', AdminUsers::class)->name('admin.users');
});

/**
 * Perfil (cualquier usuario autenticado)
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Rutas de autenticación (Breeze)
require __DIR__ . '/auth.php';
