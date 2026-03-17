<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CashIn;
use App\Models\Notification;
use App\Models\Tomax;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashInController extends Controller
{
    /** GET /api/cash-ins — user sees own, admin sees all */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = CashIn::with('user:id,name,username')->latest();

        if ($user->isMember()) {
            $query->where('user_id', $user->id);
        }

        return response()->json($query->get());
    }

    /** POST /api/cash-ins — user submits a cash-in request */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|in:10,50,100,500,1000',
        ]);

        $cashIn = CashIn::create([
            'user_id' => $request->user()->id,
            'amount' => $request->amount,
            'status' => CashIn::STATUS_PENDING,
        ]);

        return response()->json([
            'message' => 'Cash-in request submitted. Waiting for admin confirmation.',
            'cash_in' => $cashIn,
        ], 201);
    }

    /** POST /api/cash-ins/{id}/approve — admin confirms the deposit */
    public function approve(Request $request, CashIn $cashIn): JsonResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        if ($cashIn->status !== CashIn::STATUS_PENDING) {
            return response()->json(['message' => 'Cash-in is not pending.'], 422);
        }

        DB::transaction(function () use ($cashIn, $request) {
            $user = $cashIn->user;

            $cashIn->update([
                'status' => CashIn::STATUS_APPROVED,
                'confirmed_by' => $request->user()->id,
                'admin_note' => $request->admin_note,
                'confirmed_at' => now(),
            ]);

            // Add to user balance
            $newBalance = $user->balance + $cashIn->amount;
            $user->update(['balance' => $newBalance]);

            // Update Tomax
            $currentTomax = Tomax::current();
            
            Tomax::create([
                'amount' => $currentTomax + $cashIn->amount,
                'previous_amount' => $currentTomax,
                'reason' => "Cash-in from {$user->name}",
                'updated_by' => $request->user()->id,
            ]);

            // Record transaction
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'in',
                'amount' => $cashIn->amount,
                'description' => 'Cash in deposit',
                'source' => Transaction::SOURCE_CASH_IN,
                'reference_id' => $cashIn->id,
                'reference_type' => CashIn::class,
                'balance_after' => $newBalance,
                'date' => today(),
            ]);

            // Notify user
            Notification::notify(
                $user->id,
                Notification::TYPE_CASHIN_APPROVED,
                'Cash-In Confirmed',
                "Your cash-in of ₱{$cashIn->amount} has been confirmed and added to your balance.",
                $cashIn
            );
        });

        return response()->json(['message' => 'Cash-in approved.', 'cash_in' => $cashIn->fresh()]);
    }

    /** POST /api/cash-ins/{id}/reject — admin rejects */
    public function reject(Request $request, CashIn $cashIn): JsonResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        if ($cashIn->status !== CashIn::STATUS_PENDING) {
            return response()->json(['message' => 'Cash-in is not pending.'], 422);
        }

        $cashIn->update([
            'status' => CashIn::STATUS_REJECTED,
            'confirmed_by' => $request->user()->id,
            'admin_note' => $request->admin_note,
            'confirmed_at' => now(),
        ]);

        Notification::notify(
            $cashIn->user_id,
            Notification::TYPE_CASHIN_REJECTED,
            'Cash-In Rejected',
            "Your cash-in of ₱{$cashIn->amount} was rejected." .
            ($request->admin_note ? " Reason: {$request->admin_note}" : ''),
            $cashIn
        );

        return response()->json(['message' => 'Cash-in rejected.', 'cash_in' => $cashIn->fresh()]);
    }
}