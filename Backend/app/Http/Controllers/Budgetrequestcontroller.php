<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BudgetRequest;
use App\Models\Notification;
use App\Models\Tomax;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetRequestController extends Controller
{
    /** GET /api/budget-requests — user sees own, admin sees all */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = BudgetRequest::with('user:id,name,username')
            ->latest();

        if ($user->isMember()) {
            $query->where('user_id', $user->id);
        }

        return response()->json($query->get());
    }

    /** POST /api/budget-requests — user submits a budget request */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $user = $request->user();
        $maxAllowed = Tomax::maxBudget();
        $tomax = Tomax::current();

        // Only one pending request at a time
        $hasPending = BudgetRequest::where('user_id', $user->id)
            ->where('status', BudgetRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            return response()->json(['message' => 'You already have a pending request.'], 422);
        }

        // Max 1 request per day
        $requestedToday = BudgetRequest::where('user_id', $user->id)
            ->whereDate('created_at', today())
            ->whereIn('status', [BudgetRequest::STATUS_PENDING, BudgetRequest::STATUS_APPROVED])
            ->exists();

        if ($requestedToday) {
            return response()->json(['message' => 'You can only submit one request per day.'], 422);
        }

        if ($request->amount > $maxAllowed) {
            return response()->json([
                'message' => "Amount exceeds maximum allowed (₱{$maxAllowed}).",
                'max_allowed' => $maxAllowed,
            ], 422);
        }

        $budgetRequest = BudgetRequest::create([
            'user_id' => $user->id,
            'amount' => $request->amount,
            'tomax_at_request' => $tomax,
            'max_allowed' => $maxAllowed,
            'reason' => $request->reason,
            'status' => BudgetRequest::STATUS_PENDING,
        ]);

        return response()->json([
            'message' => 'Budget request submitted successfully.',
            'request' => $budgetRequest,
        ], 201);
    }

    /** POST /api/budget-requests/{id}/approve — admin approves */
    public function approve(Request $request, BudgetRequest $budgetRequest): JsonResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        if (!$budgetRequest->isPending()) {
            return response()->json(['message' => 'This request is no longer pending.'], 422);
        }

        DB::transaction(function () use ($budgetRequest, $request) {
            $user = $budgetRequest->user;

            $budgetRequest->update([
                'status' => BudgetRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'admin_note' => $request->admin_note,
                'reviewed_at' => now(),
            ]);

            $newBalance = $user->balance + $budgetRequest->amount;
            $user->update(['balance' => $newBalance]);

            $currentTomax = Tomax::current();

            Tomax::create([
                'amount' => $currentTomax - $budgetRequest->amount,
                'previous_amount' => $currentTomax,
                'reason' => "Budget approved for {$user->name}: {$budgetRequest->reason}",
                'updated_by' => $request->user()->id,
            ]);

            // Record transaction
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'in',
                'amount' => $budgetRequest->amount,
                'description' => "Budget approved: {$budgetRequest->reason}",
                'source' => Transaction::SOURCE_BUDGET,
                'reference_id' => $budgetRequest->id,
                'reference_type' => BudgetRequest::class,
                'balance_after' => $newBalance,
                'date' => today(),
            ]);

            // Notify user
            Notification::notify(
                $user->id,
                Notification::TYPE_BUDGET_APPROVED,
                'Budget Approved',
                "Your budget request of ₱{$budgetRequest->amount} has been approved.",
                $budgetRequest
            );
        });

        return response()->json(['message' => 'Budget request approved.', 'request' => $budgetRequest->fresh()]);
    }

    /** POST /api/budget-requests/{id}/reject — admin rejects */
    public function reject(Request $request, BudgetRequest $budgetRequest): JsonResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        if (!$budgetRequest->isPending()) {
            return response()->json(['message' => 'This request is no longer pending.'], 422);
        }

        $budgetRequest->update([
            'status' => BudgetRequest::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'admin_note' => $request->admin_note,
            'reviewed_at' => now(),
        ]);

        Notification::notify(
            $budgetRequest->user_id,
            Notification::TYPE_BUDGET_REJECTED,
            'Budget Rejected',
            "Your budget request of ₱{$budgetRequest->amount} was rejected." .
            ($request->admin_note ? " Reason: {$request->admin_note}" : ''),
            $budgetRequest
        );

        return response()->json(['message' => 'Budget request rejected.', 'request' => $budgetRequest->fresh()]);
    }

    /** POST /api/budget-requests/{id}/cancel — user cancels own pending request */
    public function cancel(Request $request, BudgetRequest $budgetRequest): JsonResponse
    {
        if ($budgetRequest->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if (!$budgetRequest->isPending()) {
            return response()->json(['message' => 'Only pending requests can be cancelled.'], 422);
        }

        $budgetRequest->update(['status' => BudgetRequest::STATUS_CANCELLED]);

        return response()->json(['message' => 'Request cancelled.']);
    }
}