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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete()
                ->index();

            // Principal pinjaman, bisa 0 default
            $table->decimal('principal', 15, 2)->default(0);

            // Suku bunga per bulan
            $table->decimal('interest_rate', 5, 2)->default(0.5);

            $table->integer('tenor_months')->default(1);

            // Total interest dan total payable dibuat nullable dulu agar tidak error
            $table->decimal('total_interest', 15, 2)->nullable();
            $table->decimal('total_payable', 15, 2)->nullable();

            // Sisa principal & interest
            $table->decimal('remaining_principal', 15, 2)->default(0);
            $table->decimal('remaining_interest', 15, 2)->default(0);

            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'active',
                'completed',
                'defaulted'
            ])->default('pending')->index();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};