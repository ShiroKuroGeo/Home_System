<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 12, 2);
            $table->decimal('tomax_at_request', 12, 2);   // snapshot of Tomax
            $table->decimal('max_allowed', 12, 2);         // 30% of Tomax
            $table->decimal('interest_rate', 5, 2)->default(5.00); // percentage
            $table->decimal('interest_amount', 12, 2);     // computed: amount * rate / 100
            $table->decimal('total_due', 12, 2);           // amount + interest_amount
            $table->decimal('total_paid', 12, 2)->default(0);
            $table->decimal('remaining_balance', 12, 2);   // total_due - total_paid
            $table->string('reason');
            $table->enum('status', ['pending', 'approved', 'active', 'completed', 'rejected'])
                ->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};