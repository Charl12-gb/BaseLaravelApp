<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('bases.index')
        : redirect()->route('login.form');
})->name('home');

Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login.form');
Route::post('/connexion', [AuthController::class, 'login'])->name('login');
Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register.form');
Route::post('/inscription', [AuthController::class, 'register'])->name('register');
Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');

// Decommente ce groupe pour exiger une connexion avant d'acceder au CRUD Base.
// Route::middleware('auth')->group(function () {
Route::get('/bases', [BaseController::class, 'index'])->name('bases.index');
Route::get('/bases/creer', [BaseController::class, 'create'])->name('bases.create');
Route::post('/bases', [BaseController::class, 'store'])->name('bases.store');
Route::get('/bases/{base}', [BaseController::class, 'show'])->name('bases.show');
Route::get('/bases/{base}/modifier', [BaseController::class, 'edit'])->name('bases.edit');
Route::put('/bases/{base}', [BaseController::class, 'update'])->name('bases.update');
Route::delete('/bases/{base}', [BaseController::class, 'destroy'])->name('bases.destroy');
// });
