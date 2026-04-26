<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Account\CreateAccountController;
use App\Http\Controllers\Api\V1\Account\ListAccountsController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Transaction\DeleteTransactionController;
use App\Http\Controllers\Api\V1\Transaction\ListTransactionsController;
use App\Http\Controllers\Api\V1\Transaction\ShowTransactionController;
use App\Http\Controllers\Api\V1\Withdraw\WithdrawController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', static fn () => ['pong' => true]);

Route::middleware('throttle:auth')->group(static function (): void {
    Route::post('/auth/register', RegisterController::class);
    Route::post('/auth/login', LoginController::class);
});

Route::middleware('auth:sanctum')->group(static function (): void {
    Route::post('/auth/logout', LogoutController::class);

    Route::get('/accounts', ListAccountsController::class);
    Route::post('/accounts', CreateAccountController::class);

    Route::middleware(['throttle:withdraw', 'idempotency'])
        ->post('/atm/withdraw', WithdrawController::class);

    Route::get('/transactions', ListTransactionsController::class);

    Route::get('/transactions/{transaction}', ShowTransactionController::class)
        ->whereNumber('transaction')
        ->middleware('can:view,transaction');

    Route::delete('/transactions/{transaction}', DeleteTransactionController::class)
        ->whereNumber('transaction')
        ->middleware('can:delete,transaction');
});
