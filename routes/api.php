<?php

use App\Http\Controllers\Api\CustomerTransferController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');
Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->whereNumber('transfer')->name('transfers.show');
Route::patch('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->whereNumber('transfer')->name('transfers.cancel');
Route::get('/customers/{customer}/transfers', [CustomerTransferController::class, 'index'])->whereNumber('customer')->name('customers.transfers.index');
