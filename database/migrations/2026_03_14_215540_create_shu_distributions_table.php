<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pendapatan lain per periode (input manual)
        Schema::create('shu_other_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shu_period_id')->constrained('shu_periods')->cascadeOnDelete();
            $table->string('description');        // nama pendapatan
            $table->decimal('amount', 15, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Distribusi SHU per anggota per periode
        Schema::create('shu_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shu_period_id')->constrained('shu_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Snapshot partisipasi anggota saat kalkulasi
            $table->decimal('simpanan_total', 15, 2)->default(0);   // total simpanan anggota
            $table->decimal('pinjaman_total', 15, 2)->default(0);   // total pinjaman anggota (principal yg terbayar)

            // Bobot partisipasi (0.0000 - 1.0000)
            $table->decimal('bobot_modal', 10, 8)->default(0);      // simpanan_i / total_simpanan
            $table->decimal('bobot_usaha', 10, 8)->default(0);      // pinjaman_i / total_pinjaman

            // Hasil SHU
            $table->decimal('shu_modal', 15, 2)->default(0);        // jasa simpanan
            $table->decimal('shu_usaha', 15, 2)->default(0);        // jasa pinjaman
            $table->decimal('shu_total', 15, 2)->default(0);        // total SHU anggota ini

            // Pembayaran
            $table->enum('status', ['pending', 'paid'])->default('pending');
            $table->enum('paid_method', ['simpanan', 'tunai', 'transfer'])->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Satu anggota hanya bisa punya 1 distribusi per periode
            $table->unique(['shu_period_id', 'user_id'], 'shu_dist_period_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shu_distributions');
        Schema::dropIfExists('shu_other_incomes');
    }
};