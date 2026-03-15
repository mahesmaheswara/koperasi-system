<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shu_periods', function (Blueprint $table) {
            $table->id();

            // Periode tahunan
            $table->smallInteger('year')->unique();
            $table->date('period_start');
            $table->date('period_end');

            // Pendapatan
            $table->decimal('income_interest', 15, 2)->default(0);  // otomatis dari bunga
            $table->decimal('income_other',    15, 2)->default(0);  // total dari shu_other_incomes
            $table->decimal('operational_cost',15, 2)->default(0);  // biaya operasional (manual)

            // Computed
            $table->decimal('total_income', 15, 2)->default(0);     // income_interest + income_other
            $table->decimal('total_shu',    15, 2)->default(0);     // total_income - operational_cost

            // Alokasi persentase (admin set, total harus <= 100)
            $table->decimal('pct_modal',    5, 2)->default(40.00);  // jasa modal (simpanan)
            $table->decimal('pct_usaha',    5, 2)->default(40.00);  // jasa usaha (pinjaman)
            $table->decimal('pct_cadangan', 5, 2)->default(20.00);  // cadangan koperasi

            // Dana per alokasi (computed saat calculate)
            $table->decimal('dana_modal',    15, 2)->default(0);
            $table->decimal('dana_usaha',    15, 2)->default(0);
            $table->decimal('dana_cadangan', 15, 2)->default(0);

            // Snapshot total simpanan + pinjaman saat kalkulasi
            $table->decimal('total_simpanan_anggota', 15, 2)->default(0);
            $table->decimal('total_pinjaman_anggota', 15, 2)->default(0);

            // Status workflow
            $table->enum('status', ['draft', 'calculated', 'distributed'])->default('draft');

            // Catatan
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamp('distributed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shu_periods');
    }
};