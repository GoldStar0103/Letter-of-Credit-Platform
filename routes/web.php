<?php

use App\Http\Controllers\Admin\ImportacaoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CartaController;
use App\Http\Controllers\ReservaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/cartas', [CartaController::class, 'index'])->name('cartas.index');

    Route::get('/reservas', [ReservaController::class, 'index'])->name('reservas.index');
    Route::post('/reservas', [ReservaController::class, 'store'])->name('reservas.store');
    Route::patch('/reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');
    Route::patch('/reservas/{reserva}/concluir', [ReservaController::class, 'concluir'])->name('reservas.concluir');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/importacoes', [ImportacaoController::class, 'create'])->name('importacoes.create');
        Route::post('/importacoes', [ImportacaoController::class, 'store'])->name('importacoes.store');
    });
});
