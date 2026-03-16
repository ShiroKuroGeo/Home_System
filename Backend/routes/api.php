<?php

use App\Models\User;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetRequestController;
use App\Http\Controllers\CashInController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanPaymentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TomaxController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ─── Public routes ────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::get('getUsers', function(){
    return User::get();
});

// ─── Authenticated routes ─────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Tomax — read for all, write for admin only
    Route::get('tomax', [TomaxController::class, 'index']);
    Route::get('tomax/history', [TomaxController::class, 'history']);
    Route::post('tomax', [TomaxController::class, 'update']); // admin only

    // Budget Requests
    Route::get('budget-requests', [BudgetRequestController::class, 'index']);
    Route::post('budget-requests', [BudgetRequestController::class, 'store']);
    Route::post('budget-requests/{budgetRequest}/approve', [BudgetRequestController::class, 'approve']); // admin
    Route::post('budget-requests/{budgetRequest}/reject', [BudgetRequestController::class, 'reject']);  // admin
    Route::post('budget-requests/{budgetRequest}/cancel', [BudgetRequestController::class, 'cancel']);  // user

    // Loans
    Route::get('loans', [LoanController::class, 'index']);
    Route::get('loans/active', [LoanController::class, 'active']);
    Route::post('loans', [LoanController::class, 'store']);
    Route::post('loans/{loan}/approve', [LoanController::class, 'approve']); // admin
    Route::post('loans/{loan}/reject', [LoanController::class, 'reject']);  // admin

    // Loan Payments
    Route::get('loans/{loan}/payments', [LoanPaymentController::class, 'index']);
    Route::post('loans/{loan}/payments', [LoanPaymentController::class, 'store']);

    // Cash In
    Route::get('cash-ins', [CashInController::class, 'index']);
    Route::post('cash-ins', [CashInController::class, 'store']);
    Route::post('cash-ins/{cashIn}/approve', [CashInController::class, 'approve']); // admin
    Route::post('cash-ins/{cashIn}/reject', [CashInController::class, 'reject']);  // admin

    // Expenses
    Route::get('expenses', [ExpenseController::class, 'index']);
    Route::post('expenses', [ExpenseController::class, 'store']);
    Route::put('expenses/{expense}', [ExpenseController::class, 'update']);
    Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy']);

    // Transactions
    Route::get('transactions', [TransactionController::class, 'index']);

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);

    // Users — admin only
    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::post('users/{user}/adjust-balance', [UserController::class, 'adjustBalance']);
});