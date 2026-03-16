<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Notification;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanPaymentController extends Controller
{
    /** GET /api/loans/{loan}/payments — payment history for a loan */
    public function index(Loan $loan): JsonResponse
    {
        return response()->json($loan->payments()->latest()->get());
    }

    /** POST /api/loans/{loan}/payments — user makes a payment */
    public function store(Request $request, Loan $loan): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'note'   => 'nullable|string|max:255',
        ]);

        $user = $request->user();

        if ($loan->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($loan->status !== Loan::STATUS_ACTIVE) {
            return response()->json(['message' => 'This loan is not active.'], 422);
        }

        if ($request->amount > $loan->remaining_balance) {
            return response()->json([
                'message'   => "Payment exceeds remaining balance of ₱{$loan->remaining_balance}.",
                'remaining' => $loan->remaining_balance,
            ], 422);
        }

        if ($user->balance < $request->amount) {
            return response()->json([
                'message' => 'Insufficient balance.',
                'balance' => $user->balance,
            ], 422);
        }

        DB::transaction(function () use ($loan, $request, $user) {
            $remainingAfter = $loan->remaining_balance - $request->amount;
            $newTotalPaid   = $loan->total_paid + $request->amount;

            // Record payment
            $payment = LoanPayment::create([
                'loan_id'         => $loan->id,
                'user_id'         => $user->id,
                'amount'          => $request->amount,
                'remaining_after' => $remainingAfter,
                'note'            => $request->note,
            ]);

            // Update loan
            $loan->update([
                'total_paid'        => $newTotalPaid,
                'remaining_balance' => $remainingAfter,
                'status'            => $remainingAfter <= 0 ? Loan::STATUS_COMPLETED : Loan::STATUS_ACTIVE,
                'completed_at'      => $remainingAfter <= 0 ? now() : null,
            ]);

            // Deduct from user balance
            $newBalance = $user->balance - $request->amount;
            $user->update(['balance' => $newBalance]);

            // Record transaction
            Transaction::create([
                'user_id'        => $user->id,
                'type'           => 'out',
                'amount'         => $request->amount,
                'description'    => 'Loan payment',
                'source'         => Transaction::SOURCE_LOAN_PAYMENT,
                'reference_id'   => $payment->id,
                'reference_type' => LoanPayment::class,
                'balance_after'  => $newBalance,
                'date'           => today(),
            ]);

            // Notify
            Notification::notify(
                $user->id,
                Notification::TYPE_PAYMENT_RECEIVED,
                'Payment Recorded',
                $remainingAfter <= 0
                    ? 'Congratulations! Your loan is fully paid.'
                    : "Payment of ₱{$request->amount} recorded. Remaining: ₱{$remainingAfter}.",
                $loan
            );
        });

        return response()->json([
            'message' => 'Payment recorded.',
            'loan'    => $loan->fresh()->load('payments'),
        ]);
    }
}