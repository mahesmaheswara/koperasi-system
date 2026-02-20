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
        Schema::create('loan_installments', function (Blueprint $table) {
        $table->id();

        $table->foreignId('loan_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->integer('installment_number');
        $table->date('due_date');

        $table->decimal('principal_amount', 15, 2);
        $table->decimal('interest_amount', 15, 2);
        $table->decimal('total_amount', 15, 2);

        $table->decimal('paid_principal', 15, 2)->default(0);
        $table->decimal('paid_interest', 15, 2)->default(0);

        $table->decimal('penalty_amount', 15, 2)->default(0);

        $table->enum('status', [
            'unpaid',
            'partial',
            'paid',
            'overdue'
        ])->default('unpaid')->index();

        $table->timestamp('paid_at')->nullable();

        $table->timestamps();

        $table->unique(['loan_id', 'installment_number']);
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_installments');
    }
};
