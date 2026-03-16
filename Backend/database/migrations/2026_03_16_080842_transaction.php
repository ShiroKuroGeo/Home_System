<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['in', 'out']);
            $table->decimal('amount', 12, 2);
            $table->string('description');
            $table->enum('source', [
                'budget_request',
                'loan',
                'loan_payment',
                'cash_in',
                'expense',
                'manual',
            ]);
            // Polymorphic: links back to the originating record
            $table->nullableMorphs('reference');           // reference_id + reference_type
            $table->decimal('balance_after', 12, 2);       // user balance snapshot after this txn
            $table->date('date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};