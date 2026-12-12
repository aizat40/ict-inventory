<?php

use App\Http\Controllers\ContractorController;
use App\Http\Controllers\ContractorDashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProjectAccessController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\UserManagementController;
use App\Http\Middleware\AuthorizeContractors;
use App\Http\Middleware\RedirectContractorDashboard;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', RedirectContractorDashboard::class, 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::get('/contractor/dashboard', ContractorDashboardController::class)
    ->middleware(['auth', 'can:view-contractor-dashboard', 'cache.headers:no_store;private'])
    ->name('contractor.dashboard');

Route::get('/super-admin/dashboard', SuperAdminDashboardController::class)
    ->middleware(['auth', 'can:view-super-admin-dashboard', 'cache.headers:no_store;private'])
    ->name('super-admin.dashboard');

Route::middleware(['auth', AuthorizeContractors::class, 'cache.headers:no_store;private'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::resource('contractors', ContractorController::class)->except(['create', 'edit']);
        Route::resource('projects', ProjectController::class)->except(['create', 'edit']);
        Route::get('project-access', [ProjectAccessController::class, 'index'])->name('project-access.index');
        Route::get('project-access/{user}/projects', [ProjectAccessController::class, 'projects'])->name('project-access.projects');
        Route::patch('project-access/{user}', [ProjectAccessController::class, 'update'])->name('project-access.update');
        Route::post('devices/models', [DeviceController::class, 'storeModel'])->name('devices.models.store');
        Route::resource('devices', DeviceController::class)->except(['create', 'edit']);
        Route::resource('users', UserManagementController::class)->only(['index', 'show', 'store', 'update']);
        Route::patch('users/{user}/password', [UserManagementController::class, 'resetPassword'])->name('users.password');
        Route::patch('users/{user}/disable', [UserManagementController::class, 'disable'])->name('users.disable');
        Route::patch('users/{user}/enable', [UserManagementController::class, 'enable'])->name('users.enable');
    });

require __DIR__.'/settings.php';
