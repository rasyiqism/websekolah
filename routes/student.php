<?php

use App\Http\Controllers\Student\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:siswa|orang-tua|super-admin'])
    ->prefix('portal')
    ->name('student.portal.')
    ->group(function () {
        Route::get('/', [PortalController::class, 'index'])->name('index');
        Route::post('/invoices/{invoice}/pay', [PortalController::class, 'uploadPaymentProof'])->name('invoices.pay');
        Route::post('/leave-requests', [PortalController::class, 'storeLeaveRequest'])->name('leave-requests.store');
    });
