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
        Schema::create('fraud_logs', function (Blueprint $table) {
        $table->id();

        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('loan_id')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->string('level')->default('minor');

        $table->enum('category', [
            'late_payment',
            'manipulation',
            'document_fraud',
            'other'
        ]);

        $table->enum('severity', [
            'light',
            'medium',
            'heavy'
        ])->index();

        $table->text('description');
        $table->integer('impact_score')->default(0);
        $table->timestamps();

        // FOREIGN KEYS EXPLICIT
        $table->foreign('user_id', 'fk_fraud_user')
            ->references('id')
            ->on('users')
            ->cascadeOnDelete();

        $table->foreign('loan_id', 'fk_fraud_loan')
            ->references('id')
            ->on('loans')
            ->nullOnDelete();

        $table->foreign('created_by', 'fk_fraud_created_by')
            ->references('id')
            ->on('users')
            ->nullOnDelete();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fraud_logs');
    }
};
