<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tomax;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TomaxController extends Controller
{
    /** GET /api/tomax — get current Tomax + limits */
    public function index(): JsonResponse
    {
        $current = Tomax::latest()->first();

        return response()->json([
            'tomax'         => $current,
            'amount'        => $current?->amount ?? 0,
            'max_budget'    => Tomax::maxBudget(),
            'max_loan'      => Tomax::maxLoan(),
            'max_emergency' => Tomax::maxEmergency(),
        ]);
    }

    /** GET /api/tomax/history — full update history */
    public function history(): JsonResponse
    {
        $history = Tomax::with('updatedBy:id,name,username')
            ->latest()
            ->get();

        return response()->json($history);
    }

    /** POST /api/tomax — admin updates Tomax */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $previous = Tomax::current();

        $tomax = Tomax::create([
            'amount'          => $request->amount,
            'previous_amount' => $previous,
            'reason'          => $request->reason,
            'updated_by'      => $request->user()->id,
        ]);

        return response()->json([
            'message'       => 'Tomax updated successfully.',
            'tomax'         => $tomax,
            'max_budget'    => Tomax::maxBudget(),
            'max_loan'      => Tomax::maxLoan(),
            'max_emergency' => Tomax::maxEmergency(),
        ]);
    }
}