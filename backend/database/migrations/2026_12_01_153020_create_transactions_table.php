<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('recurring_bill_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('payment_method', 20);
            $table->string('description', 255);
            $table->unsignedBigInteger('amount_cents');
            $table->string('status', 20);
            $table->char('competence_month', 7);
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'competence_month', 'status']);
            $table->index(['recurring_bill_id', 'status', 'competence_month']);
            $table->index(['user_id', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
