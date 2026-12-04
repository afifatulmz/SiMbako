<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// TODO: tambahkan middleware('auth') setelah alur login OAuth aktif.
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
