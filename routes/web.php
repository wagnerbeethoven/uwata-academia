<?php

use App\Http\Controllers\Admin\AcademiaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Entrada pública. O botão de login com Uwata (OAuth, D8) chega com uwata-academia#8.
Route::view('/entrar', 'auth.login')->name('login');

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
