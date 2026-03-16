<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** GET /api/users — admin only, all members */
    public function index(): JsonResponse
    {
        $users = User::where('role', User::ROLE_MEMBER)
            ->withCount([
                'loans as active_loans_count' => fn($q) => $q->where('status', 'active'),
                'budgetRequests as pending_requests_count' => fn($q) => $q->where('status', 'pending'),
            ])
            ->get();

        return response()->json($users);
    }

    /** GET /api/users/{user} — single member detail */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'user' => $user,
            'active_loan' => $user->activeLoan()?->load('payments'),
            'recent_txns' => $user->transactions()->latest()->take(10)->get(),
            'expenses' => $user->expenses()->latest()->take(5)->get(),
        ]);
    }

    /** POST /api/users/{user}/adjust-balance — admin adjusts balance */
    public function adjustBalance(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric',
            'reason' => 'required|string|max:255',
        ]);

        $newBalance = $user->balance + $request->amount;

        if ($newBalance < 0) {
            return response()->json(['message' => 'Balance cannot go below zero.'], 422);
        }

        $user->update(['balance' => $newBalance]);

        Transaction::create([
            'user_id' => $user->id,
            'type' => $request->amount >= 0 ? 'in' : 'out',
            'amount' => abs($request->amount),
            'description' => "Manual adjustment: {$request->reason}",
            'source' => Transaction::SOURCE_MANUAL,
            'balance_after' => $newBalance,
            'date' => today(),
        ]);

        return response()->json([
            'message' => 'Balance adjusted.',
            'new_balance' => $newBalance,
        ]);
    }
}