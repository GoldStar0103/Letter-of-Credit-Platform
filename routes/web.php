<?php

use App\Http\Controllers\Admin\AdministradoraController as AdminAdministradoraController;
use App\Http\Controllers\Admin\CategoriaController as AdminCategoriaController;
use App\Http\Controllers\Admin\ImportacaoController;
use App\Http\Controllers\Admin\UsuarioController as AdminUsuarioController;
use App\Http\Controllers\AdministradoraController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CartaController;
use App\Http\Controllers\FichaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JuncaoController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\ReservaDocumentoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

// Catálogo público: as cartas ficam visíveis pra qualquer visitante, só a
// reserva e a pré-análise exigem login (ver grupo "auth" abaixo).
Route::get('/cartas', [CartaController::class, 'index'])->name('cartas.index');
Route::get('/administradoras', [AdministradoraController::class, 'index'])->name('administradoras.index');

// Link de documentos da pré-análise: o cliente final usa sem login, só com
// o token que o corretor envia (ver ReservaService::reservar).
Route::get('/reservas/documentos/{token}', [ReservaDocumentoController::class, 'show'])->name('reservas.documentos.show');
Route::post('/reservas/documentos/{token}', [ReservaDocumentoController::class, 'store'])->name('reservas.documentos.store');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/reservas', [ReservaController::class, 'index'])->name('reservas.index');
    Route::post('/reservas', [ReservaController::class, 'store'])->name('reservas.store');
    Route::patch('/reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');
    Route::patch('/reservas/{reserva}/concluir', [ReservaController::class, 'concluir'])->name('reservas.concluir');
    Route::get('/reservas/{reserva}/documentos/{tipo}', [ReservaDocumentoController::class, 'download'])->name('reservas.documentos.download');

    Route::get('/juncoes', [JuncaoController::class, 'index'])->name('juncoes.index');
    Route::post('/juncoes', [JuncaoController::class, 'store'])->name('juncoes.store');

    Route::get('/fichas', [FichaController::class, 'mostrar'])->name('fichas.mostrar');

    Route::get('/notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes.index');
    Route::patch('/notificacoes/{notificacao}/marcar-lida', [NotificacaoController::class, 'marcarComoLida'])->name('notificacoes.marcar_lida');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/importacoes', [ImportacaoController::class, 'create'])->name('importacoes.create');
        Route::post('/importacoes', [ImportacaoController::class, 'store'])->name('importacoes.store');

        Route::resource('administradoras', AdminAdministradoraController::class)->except(['show', 'destroy']);
        Route::resource('categorias', AdminCategoriaController::class)->except(['show', 'destroy']);
        Route::resource('usuarios', AdminUsuarioController::class)->except(['show', 'destroy']);
    });
});
