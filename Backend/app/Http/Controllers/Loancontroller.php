<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Notification;
use App\Models\Tomax;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    /** GET /api/loans — user sees own, admin sees all */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Loan::with('user:id,name,username')->latest();

        if ($user->isMember()) {
            $query->where('user_id', $user->id);
        }

        return response()->json($query->get());
    }

    /** GET /api/loans/active — user's current active loan */
    public function active(Request $request): JsonResponse
    {
        $loan = $request->user()->activeLoan();

        if (!$loan) {
            return response()->json(['message' => 'No active loan.'], 404);
        }

        return response()->json($loan->load('payments'));
    }

    /** POST /api/loans — user submits loan request */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $user = $request->user();
        $maxAllowed = Tomax::maxLoan();
        $tomax = Tomax::current();

        if ($user->hasActiveLoan()) {
            return response()->json(['message' => 'You already have an active or pending loan.'], 422);
        }

        if ($request->amount > $maxAllowed) {
            return response()->json([
                'message' => "Amount exceeds maximum loan (₱{$maxAllowed}).",
                'max_allowed' => $maxAllowed,
            ], 422);
        }

        $totals = Loan::computeTotals($request->amount);

        $loan = Loan::create([
            'user_id' => $user->id,
            'amount' => $request->amount,
            'tomax_at_request' => $tomax,
            'max_allowed' => $maxAllowed,
            'interest_rate' => 5.00,
            'interest_amount' => $totals['interest_amount'],
            'total_due' => $totals['total_due'],
            'total_paid' => 0,
            'remaining_balance' => $totals['remaining_balance'],
            'reason' => $request->reason,
            'status' => Loan::STATUS_PENDING,
        ]);

        return response()->json([
            'message' => 'Loan request submitted.',
            'loan' => $loan,
        ], 201);
    }

    /** POST /api/loans/{id}/approve — admin approves */
    public function approve(Request $request, Loan $loan): JsonResponse
    {
        $request->validate([
            'due_date' => 'required|date|after:today',
            'admin_note' => 'nullable|string|max:255',
        ]);

        if ($loan->status !== Loan::STATUS_PENDING) {
            return response()->json(['message' => 'Loan is not pending.'], 422);
        }

        DB::transaction(function () use ($loan, $request) {
            $user = $loan->user;

            $loan->update([
                'status' => Loan::STATUS_ACTIVE,
                'reviewed_by' => $request->user()->id,
                'admin_note' => $request->admin_note,
                'reviewed_at' => now(),
                'due_date' => $request->due_date,
            ]);

            // Add loan amount to user balance
            $newBalance = $user->balance + $loan->amount;
            $user->update(['balance' => $newBalance]);

            // Record transaction
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'in',
                'amount' => $loan->amount,
                'description' => "Loan approved: {$loan->reason}",
                'source' => Transaction::SOURCE_LOAN,
                'reference_id' => $loan->id,
                'reference_type' => Loan::class,
                'balance_after' => $newBalance,
                'date' => today(),
            ]);

            Notification::notify(
                $user->id,
                Notification::TYPE_LOAN_APPROVED,
                'Loan Approved',
                "Your loan of ₱{$loan->amount} has been approved. Total due: ₱{$loan->total_due}.",
                $loan
            );
        });

        return response()->json(['message' => 'Loan approved.', 'loan' => $loan->fresh()]);
    }

    /** POST /api/loans/{id}/reject — admin rejects */
    public function reject(Request $request, Loan $loan): JsonResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        if ($loan->status !== Loan::STATUS_PENDING) {
            return response()->json(['message' => 'Loan is not pending.'], 422);
        }

        $loan->update([
            'status' => Loan::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'admin_note' => $request->admin_note,
            'reviewed_at' => now(),
        ]);

        Notification::notify(
            $loan->user_id,
            Notification::TYPE_LOAN_REJECTED,
            'Loan Rejected',
            "Your loan request of ₱{$loan->amount} was rejected." .
            ($request->admin_note ? " Reason: {$request->admin_note}" : ''),
            $loan
        );

        return response()->json(['message' => 'Loan rejected.', 'loan' => $loan->fresh()]);
    }
}