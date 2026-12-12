<?php

use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\StatementController;
use App\Livewire\Admin\AdvisorSettings;
use App\Livewire\Client\FdManager;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('portfolio')
    : redirect()->route('login')
);

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.submit');

    // Sign Up Routes (Connected with Login)
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    // Single Unified Page for BOTH Admin & Client
    Route::get('/portfolio', FdManager::class)->name('portfolio');

    // Legacy route aliases so old links never break
    Route::get('/dashboard', fn () => redirect()->route('portfolio'))->name('client.dashboard');
    Route::get('/fds', fn () => redirect()->route('portfolio'))->name('client.fds');
    Route::get('/admin/dashboard', fn () => redirect()->route('portfolio'))->name('admin.dashboard');
    Route::get('/admin/clients', fn () => redirect()->route('portfolio'))->name('admin.clients');

    // Statement PDF & Print (Works for both Client & Admin)
    Route::get('/portfolio/statement.pdf', [StatementController::class, 'pdf'])->name('client.statement.pdf');
    Route::get('/portfolio/statement/print', [StatementController::class, 'print'])->name('client.statement.print');

    // Advisor White-Label Settings (Admin only)
    Route::get('/admin/settings', AdvisorSettings::class)->name('admin.settings');
});