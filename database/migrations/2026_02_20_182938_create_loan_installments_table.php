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

            // Relasi ke table loans
            $table->foreignId('loan_id')
                ->constrained()
                ->cascadeOnDelete();

            // Nomor angsuran, wajib diisi
            $table->integer('installment_number')->comment('Nomor urut angsuran per loan');

            // Tanggal jatuh tempo
            $table->date('due_date');

            // Nominal angsuran, wajib diisi
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_amount', 15, 2);
            $table->decimal('total_amount', 15, 2);

            // Tracking pembayaran
            $table->decimal('paid_principal', 15, 2)->default(0);
            $table->decimal('paid_interest', 15, 2)->default(0);
            $table->decimal('penalty_amount', 15, 2)->default(0);

            // Status angsuran
            $table->enum('status', ['unpaid', 'partial', 'paid', 'overdue'])
                  ->default('unpaid')
                  ->index();

            // Waktu lunas
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            // Pastikan unique loan_id + installment_number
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