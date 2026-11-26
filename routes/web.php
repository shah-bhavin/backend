<?php

use App\Http\Controllers\StatementController;
use App\Http\Controllers\WebAuthController;
use App\Livewire\Admin\AdvisorSettings as AdminAdvisorSettings;
use App\Livewire\Admin\ClientOverride as AdminClientOverride;
use App\Livewire\Admin\ClientsIndex as AdminClientsIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Client\Dashboard as ClientDashboard;
use App\Livewire\Client\FdManager as ClientFdManager;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
        Route::get('/clients', AdminClientsIndex::class)->name('clients');
        Route::get('/clients/{client}/portfolio', AdminClientOverride::class)->name('clients.override');
        Route::get('/settings', AdminAdvisorSettings::class)->name('settings');
        Route::get('/clients/{client}/statement.pdf', [StatementController::class, 'adminClientPdf'])->name('clients.statement.pdf');
    });

Route::middleware(['auth', 'role:client'])
    ->prefix('portal')
    ->name('client.')
    ->group(function () {
        Route::get('/dashboard', ClientDashboard::class)->name('dashboard');
        Route::get('/fds', ClientFdManager::class)->name('fds');
        Route::get('/statement.pdf', [StatementController::class, 'clientPdf'])->name('statement.pdf');
        Route::get('/statement/print', [StatementController::class, 'clientPrint'])->name('statement.print');
    });
