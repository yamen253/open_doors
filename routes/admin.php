<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminSessionController;
use App\Http\Controllers\Admin\AdminPanelController;

Route::prefix('admin')->as('admin.')->group(function () {


    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AdminSessionController::class, 'create'])->name('login');
        Route::post('login', [AdminSessionController::class, 'store'])->name('login.store');
    });


    Route::middleware('auth:admin')->group(function () {
        Route::post('logout', [AdminSessionController::class, 'destroy'])->name('logout');

        // لوحة التحكم الرئيسية
        Route::get('/', [AdminPanelController::class, 'dashboard'])->name('dashboard');

        // إدارة المستخدمين
        Route::get('/users', [AdminPanelController::class, 'usersIndex'])->name('users.index');
        Route::get('/users/pending', [AdminPanelController::class, 'pendingUsers'])->name('users.pending');
        Route::post('/users/{user}/approve', [AdminPanelController::class, 'approveUser'])->name('users.approve');
        Route::post('/users/{user}/reject', [AdminPanelController::class, 'rejectUser'])->name('users.reject');
        Route::delete('/users/{user}', [AdminPanelController::class, 'deleteUser'])->name('users.delete');

        // مسارات المحفظة
        Route::get('/wallet-requests', [AdminPanelController::class, 'walletRequests'])->name('wallet.requests');
        Route::post('/wallet-requests/{id}/approve', [AdminPanelController::class, 'approveTopup'])->name('wallet.approve');
        Route::post('/wallet-requests/{id}/reject', [AdminPanelController::class, 'rejectTopup'])->name('wallet.reject');

    });
});
