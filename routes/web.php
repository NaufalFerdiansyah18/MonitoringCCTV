<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CameraController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DvrController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LiveviewController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TechnicalGroupController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/liveview/start', [LiveviewController::class, 'start'])->name('liveview.start');
    Route::post('/liveview/stop', [LiveviewController::class, 'stop'])->name('liveview.stop');
    Route::post('/liveview/stop-all', [LiveviewController::class, 'stopAll'])->name('liveview.stopAll');
    Route::get('/liveview/status', [LiveviewController::class, 'status'])->name('liveview.status');
    Route::post('/liveview/heartbeat', [LiveviewController::class, 'heartbeat'])->name('liveview.heartbeat');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::post('/reports/reset', [ReportController::class, 'reset'])->name('reports.reset');
    Route::patch('/reports/incidents/{downtime}/note', [ReportController::class, 'updateNote'])->name('reports.incidents.note');


    Route::middleware('role.superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('technical-groups', TechnicalGroupController::class)->except(['show']);
        Route::resource('units', UnitController::class)->except(['show']);
        Route::resource('dvrs', DvrController::class)->except(['show']);
        Route::resource('dvrs.cameras', CameraController::class)->except(['show']);

        Route::get('import', [ImportController::class, 'index'])->name('import.index');
        Route::post('import', [ImportController::class, 'store'])->name('import.store');
        Route::get('import/template', [ImportController::class, 'template'])->name('import.template');
    });
});
