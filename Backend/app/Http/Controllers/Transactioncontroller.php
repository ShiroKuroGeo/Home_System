<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /** GET /api/transactions — user sees own, admin sees all */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Transaction::with('user:id,name,username')->latest('date');

        if ($user->isMember()) {
            $query->where('user_id', $user->id);
        }

        // Filters
        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->source) {
            $query->where('source', $request->source);
        }

        if ($request->from) {
            $query->whereDate('date', '>=', $request->from);
        }

        if ($request->to) {
            $query->whereDate('date', '<=', $request->to);
        }

        $transactions = $query->get();

        return response()->json([
            'transactions' => $transactions,
            'total_in' => $transactions->where('type', 'in')->sum('amount'),
            'total_out' => $transactions->where('type', 'out')->sum('amount'),
            'net' => $transactions->where('type', 'in')->sum('amount') -
                $transactions->where('type', 'out')->sum('amount'),
        ]);
    }
}