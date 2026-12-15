<?php

use App\Http\Controllers\ContractorController;
use App\Http\Controllers\AssetQrController;
use App\Http\Controllers\AssetScanController;
use App\Http\Controllers\AssetScannerController;
use App\Http\Controllers\ContractorDashboardController;
use App\Http\Controllers\ContractorProjectController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProjectAccessController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\UserManagementController;
use App\Http\Middleware\AuthorizeContractors;
use App\Http\Middleware\RedirectContractorDashboard;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/assets/{qr_uuid}/qr', AssetQrController::class)
    ->middleware(['auth', 'throttle:60,1', 'cache.headers:no_store;private'])
    ->name('assets.qr');

Route::middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::get('/assets/{qr_uuid}/qr/download/{format}', [AssetQrController::class, 'download'])
        ->whereIn('format', ['png', 'svg'])->name('assets.qr.download');
    Route::get('/assets/{qr_uuid}/label', [AssetQrController::class, 'label'])->name('assets.label');
});

Route::get('/assets/scan/{qr_uuid}', AssetScanController::class)
    ->middleware(['auth', 'throttle:60,1'])
    ->name('assets.scan');

Route::get('/assets/scanner', AssetScannerController::class)
    ->middleware('auth')->name('assets.scanner');

Route::middleware(['auth', RedirectContractorDashboard::class, 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'can:view-user-dashboard', 'cache.headers:no_store;private'])
    ->prefix('user')->name('user.')->group(function () {
        Route::get('inventory', [\App\Http\Controllers\UserInventoryController::class, 'index'])->name('inventory.index');
        Route::post('inventory', [\App\Http\Controllers\UserInventoryController::class, 'store'])->name('inventory.store');
        Route::get('inventory/{device}', [\App\Http\Controllers\UserInventoryController::class, 'show'])->whereNumber('device')->name('inventory.show');
        Route::get('projects', [\App\Http\Controllers\AssignedProjectsController::class, 'index'])->name('projects.index');
        Route::get('projects/{project}', [\App\Http\Controllers\AssignedProjectsController::class, 'show'])->whereNumber('project')->name('projects.show');
    });

Route::get('/user/dashboard', [ContractorDashboardController::class, 'userDashboard'])
    ->middleware(['auth', 'can:view-user-dashboard', 'cache.headers:no_store;private'])
    ->name('user.dashboard');

Route::get('/contractor/dashboard', ContractorDashboardController::class)
    ->middleware(['auth', 'can:view-contractor-dashboard', 'cache.headers:no_store;private'])
    ->name('contractor.dashboard');

Route::middleware(['auth', 'can:view-contractor-dashboard', 'cache.headers:no_store;private'])
    ->prefix('contractor')
    ->name('contractor.')
    ->group(function () {
        Route::resource('projects', ContractorProjectController::class)->only(['index', 'show', 'store', 'destroy']);
        Route::get('inventory', [DeviceController::class, 'contractorIndex'])->name('inventory.index');
        Route::post('inventory', [DeviceController::class, 'contractorStore'])->name('inventory.store');
        Route::get('inventory/{device}', [DeviceController::class, 'contractorShow'])->whereNumber('device')->name('inventory.show');
        Route::delete('inventory/{device}', [DeviceController::class, 'contractorDestroy'])->whereNumber('device')->name('inventory.destroy');
    });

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
