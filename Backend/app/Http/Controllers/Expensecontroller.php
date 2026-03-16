<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    /** GET /api/expenses */
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Expense::where('user_id', $user->id)->latest('date');

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->from) {
            $query->whereDate('date', '>=', $request->from);
        }

        if ($request->to) {
            $query->whereDate('date', '<=', $request->to);
        }

        $expenses = $query->get();

        // Summary by category
        $byCategory = $expenses->groupBy('category')->map(fn($group) => [
            'total' => $group->sum('amount'),
            'count' => $group->count(),
        ]);

        return response()->json([
            'expenses'    => $expenses,
            'total'       => $expenses->sum('amount'),
            'by_category' => $byCategory,
        ]);
    }

    /** POST /api/expenses */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'description' => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0.01',
            'category'    => 'required|in:' . implode(',', array_keys(Expense::CATEGORIES)),
            'date'        => 'required|date',
        ]);

        $user = $request->user();

        if ($user->balance < $request->amount) {
            return response()->json([
                'message' => 'Insufficient balance.',
                'balance' => $user->balance,
            ], 422);
        }

        DB::transaction(function () use ($request, $user) {
            $expense = Expense::create([
                'user_id'     => $user->id,
                'description' => $request->description,
                'amount'      => $request->amount,
                'category'    => $request->category,
                'date'        => $request->date,
            ]);

            // Deduct from balance
            $newBalance = $user->balance - $request->amount;
            $user->update(['balance' => $newBalance]);

            // Record transaction
            Transaction::create([
                'user_id'        => $user->id,
                'type'           => 'out',
                'amount'         => $request->amount,
                'description'    => $request->description,
                'source'         => Transaction::SOURCE_EXPENSE,
                'reference_id'   => $expense->id,
                'reference_type' => Expense::class,
                'balance_after'  => $newBalance,
                'date'           => $request->date,
            ]);
        });

        return response()->json(['message' => 'Expense recorded.'], 201);
    }

    /** PUT /api/expenses/{expense} */
    public function update(Request $request, Expense $expense): JsonResponse
    {
        if ($expense->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'description' => 'sometimes|string|max:255',
            'amount'      => 'sometimes|numeric|min:0.01',
            'category'    => 'sometimes|in:' . implode(',', array_keys(Expense::CATEGORIES)),
            'date'        => 'sometimes|date',
        ]);

        $expense->update($request->only(['description', 'amount', 'category', 'date']));

        return response()->json(['message' => 'Expense updated.', 'expense' => $expense->fresh()]);
    }

    /** DELETE /api/expenses/{expense} */
    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        if ($expense->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $expense->delete();

        return response()->json(['message' => 'Expense deleted.']);
    }
}