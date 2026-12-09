<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistrictController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\GradeStandardController;
use App\Http\Controllers\HarvestController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\PlantingScheduleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeasonController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VarietyController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [GoogleAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [GoogleAuthController::class, 'loginWithPassword'])->name('login.password');
    Route::post('/login/demo', [GoogleAuthController::class, 'quickDemoLogin'])->name('login.demo');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/pending-approval', [GoogleAuthController::class, 'pendingApproval'])->name('pending-approval');
    Route::post('/logout', [GoogleAuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin_operator')->group(function (): void {
        Route::resource('districts', DistrictController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('warehouses', WarehouseController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::resource('seasons', SeasonController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::middleware('role:admin_operator,admin_gudang')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::resource('varieties', VarietyController::class)->except(['show']);
    Route::resource('grade-standards', GradeStandardController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('farmers', FarmerController::class);
    Route::patch('/farmers/{farmer}/status', [FarmerController::class, 'updateStatus'])->name('farmers.status');

    Route::resource('fields', FieldController::class);
    Route::patch('/fields/{field}/verify', [FieldController::class, 'verify'])->name('fields.verify');

    Route::get('/schedules', [PlantingScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/fields/{field}/schedules/generate', [PlantingScheduleController::class, 'generate'])->name('schedules.generate');
    Route::patch('/schedules/{plantingSchedule}', [PlantingScheduleController::class, 'update'])->name('schedules.update');

    Route::resource('harvests', HarvestController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::get('/harvests/{harvest}/pdf', [ReportController::class, 'harvestPdf'])->name('harvests.pdf');

    Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
    Route::get('/inspections/create', [InspectionController::class, 'create'])->name('inspections.create');
    Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');
    Route::get('/inspections/recommend-grade', [InspectionController::class, 'recommendGrade'])->name('inspections.recommend-grade');
    Route::delete('/inspections/{inspection}', [InspectionController::class, 'destroy'])->name('inspections.destroy');

    Route::middleware('role:admin_operator,admin_gudang')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    });
});
