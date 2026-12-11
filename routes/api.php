<?php

use App\Http\Controllers\Api\CustomerTransferController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\RecipientController;
use App\Http\Controllers\Api\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');
Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->whereNumber('transfer')->name('transfers.show');
Route::patch('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->whereNumber('transfer')->name('transfers.cancel');
Route::get('/customers/{customer}/recipients', [RecipientController::class, 'index'])->whereNumber('customer')->name('customers.recipients.index');
Route::post('/customers/{customer}/recipients', [RecipientController::class, 'store'])->whereNumber('customer')->name('customers.recipients.store');
Route::put('/customers/{customer}/recipients/{recipient}', [RecipientController::class, 'update'])
    ->whereNumber('customer')
    ->whereNumber('recipient')
    ->scopeBindings()
    ->name('customers.recipients.update');
Route::get('/customers/{customer}/transfers', [CustomerTransferController::class, 'index'])->whereNumber('customer')->name('customers.transfers.index');
