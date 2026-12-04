<?php

use App\Http\Controllers\Admin\AcademiaController;
use App\Http\Controllers\Auth\UwataLoginController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Entrada pública e login com Uwata (OAuth 2 com PKCE, D8).
Route::view('/entrar', 'auth.login')->name('login');
Route::get('/entrar/uwata', [UwataLoginController::class, 'redirect'])->name('login.uwata');
Route::get('/entrar/uwata/retorno', [UwataLoginController::class, 'callback'])->name('login.uwata.retorno');
Route::post('/sair', [UwataLoginController::class, 'logout'])->middleware('auth')->name('logout');

// Painel interno da equipe do Uwata (D7). Quem não é super-admin recebe 404.
Route::middleware(['auth', 'super-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('academias', [AcademiaController::class, 'index'])->name('academias.index');
    Route::get('academias/nova', [AcademiaController::class, 'create'])->name('academias.create');
    Route::post('academias', [AcademiaController::class, 'store'])->name('academias.store');
    Route::get('academias/{academia}', [AcademiaController::class, 'edit'])->whereNumber('academia')->name('academias.edit');
    Route::put('academias/{academia}', [AcademiaController::class, 'update'])->whereNumber('academia')->name('academias.update');
    Route::post('academias/{academia}/suspender', [AcademiaController::class, 'suspender'])->whereNumber('academia')->name('academias.suspender');
    Route::post('academias/{academia}/reativar', [AcademiaController::class, 'reativar'])->whereNumber('academia')->name('academias.reativar');
});
