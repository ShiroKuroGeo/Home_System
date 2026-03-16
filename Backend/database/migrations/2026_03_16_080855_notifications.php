<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('message');
            $table->enum('type', [
                'budget_approved',
                'budget_rejected',
                'loan_approved',
                'loan_rejected',
                'loan_due_soon',
                'loan_overdue',
                'cashin_approved',
                'cashin_rejected',
                'balance_low',
                'payment_received',
                'general',
            ])->default('general');
            $table->boolean('is_read')->default(false);
            $table->nullableMorphs('reference');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};