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
    Route::get('/complete-profile', [GoogleAuthController::class, 'showCompleteProfile'])->name('farmer.complete-profile');
    Route::post('/complete-profile', [GoogleAuthController::class, 'storeCompleteProfile'])->name('farmer.complete-profile.store');
    Route::get('/pending-approval', [GoogleAuthController::class, 'pendingApproval'])->name('pending-approval');
    Route::post('/logout', [GoogleAuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin_operator')->group(function (): void {
        Route::resource('districts', DistrictController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('warehouses', WarehouseController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('seasons', SeasonController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('role:admin_operator,admin_gudang')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('/varieties', [VarietyController::class, 'index'])->name('varieties.index');
    Route::get('/grade-standards', [GradeStandardController::class, 'index'])->name('grade-standards.index');

    Route::middleware('role:admin_gudang')->group(function (): void {
        Route::get('/varieties/create', [VarietyController::class, 'create'])->name('varieties.create');
        Route::post('/varieties', [VarietyController::class, 'store'])->name('varieties.store');
        Route::get('/varieties/{variety}/edit', [VarietyController::class, 'edit'])->name('varieties.edit');
        Route::put('/varieties/{variety}', [VarietyController::class, 'update'])->name('varieties.update');
        Route::patch('/varieties/{variety}', [VarietyController::class, 'update']);
        Route::delete('/varieties/{variety}', [VarietyController::class, 'destroy'])->name('varieties.destroy');

        Route::post('/grade-standards', [GradeStandardController::class, 'store'])->name('grade-standards.store');
        Route::put('/grade-standards/{grade_standard}', [GradeStandardController::class, 'update'])->name('grade-standards.update');
        Route::patch('/grade-standards/{grade_standard}', [GradeStandardController::class, 'update']);
        Route::delete('/grade-standards/{grade_standard}', [GradeStandardController::class, 'destroy'])->name('grade-standards.destroy');
    });

    Route::middleware('role:petugas_lapangan')->group(function (): void {
        Route::get('/farmers/create', [FarmerController::class, 'create'])->name('farmers.create');
        Route::post('/farmers', [FarmerController::class, 'store'])->name('farmers.store');
        Route::get('/fields/create', [FieldController::class, 'create'])->name('fields.create');
        Route::post('/fields', [FieldController::class, 'store'])->name('fields.store');
        Route::get('/fields/{field}/edit', [FieldController::class, 'edit'])->name('fields.edit');
        Route::put('/fields/{field}', [FieldController::class, 'update'])->name('fields.update');
        Route::patch('/fields/{field}', [FieldController::class, 'update']);
        Route::patch('/schedules/{plantingSchedule}', [PlantingScheduleController::class, 'update'])->name('schedules.update');
    });

    Route::middleware('role:petugas_lapangan,admin_gudang')->group(function (): void {
        Route::get('/farmers/{farmer}/edit', [FarmerController::class, 'edit'])->name('farmers.edit');
        Route::put('/farmers/{farmer}', [FarmerController::class, 'update'])->name('farmers.update');
        Route::patch('/farmers/{farmer}', [FarmerController::class, 'update']);
    });

    Route::middleware('role:admin_gudang')->group(function (): void {
        Route::patch('/farmers/{farmer}/status', [FarmerController::class, 'updateStatus'])->name('farmers.status');
        Route::delete('/farmers/{farmer}', [FarmerController::class, 'destroy'])->name('farmers.destroy');

        Route::patch('/fields/{field}/verify', [FieldController::class, 'verify'])->name('fields.verify');
        Route::delete('/fields/{field}', [FieldController::class, 'destroy'])->name('fields.destroy');

        Route::post('/fields/{field}/schedules/generate', [PlantingScheduleController::class, 'generate'])->name('schedules.generate');

        Route::get('/harvests/create', [HarvestController::class, 'create'])->name('harvests.create');
        Route::post('/harvests', [HarvestController::class, 'store'])->name('harvests.store');
        Route::delete('/harvests/{harvest}', [HarvestController::class, 'destroy'])->name('harvests.destroy');

        Route::get('/inspections/create', [InspectionController::class, 'create'])->name('inspections.create');
        Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');
        Route::get('/inspections/recommend-grade', [InspectionController::class, 'recommendGrade'])->name('inspections.recommend-grade');
        Route::delete('/inspections/{inspection}', [InspectionController::class, 'destroy'])->name('inspections.destroy');
    });

    Route::get('/farmers', [FarmerController::class, 'index'])->name('farmers.index');
    Route::get('/farmers/{farmer}', [FarmerController::class, 'show'])->name('farmers.show');

    Route::get('/fields', [FieldController::class, 'index'])->name('fields.index');
    Route::get('/fields/{field}', [FieldController::class, 'show'])->name('fields.show');

    Route::get('/schedules', [PlantingScheduleController::class, 'index'])->name('schedules.index');

    Route::get('/harvests', [HarvestController::class, 'index'])->name('harvests.index');
    Route::get('/harvests/{harvest}', [HarvestController::class, 'show'])->name('harvests.show');
    Route::get('/harvests/{harvest}/pdf', [ReportController::class, 'harvestPdf'])->name('harvests.pdf');

    Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');

    Route::middleware('role:admin_operator,admin_gudang')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    });
});
