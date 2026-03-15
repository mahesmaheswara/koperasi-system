<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | Tabel histori distribusi bagi hasil per anggota per bulan
    |--------------------------------------------------------------------------
    */
    public function up(): void
    {
        Schema::create('saving_profits', function (Blueprint $table) {
            $table->id();

            // Akun simpanan sukarela yang mendapat bagi hasil
            $table->foreignId('savings_id')
                ->constrained('savings')
                ->cascadeOnDelete();

            // Rate yang digunakan saat distribusi
            $table->foreignId('saving_rate_id')
                ->constrained('saving_rates')
                ->cascadeOnDelete();

            // Saldo awal periode (dasar perhitungan)
            $table->decimal('principal_amount', 15, 2);

            // Hasil bagi yang didistribusikan
            $table->decimal('profit_amount', 15, 2);

            // Periode distribusi (1 bulan)
            $table->date('period_start'); // tanggal 1 bulan
            $table->date('period_end');   // tanggal akhir bulan

            // Kapan admin melakukan distribusi
            $table->timestamp('distributed_at')->nullable();

            // Admin yang melakukan distribusi
            $table->foreignId('distributed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Status distribusi
            $table->enum('status', ['pending', 'distributed', 'rolled_back'])
                ->default('pending');

            $table->timestamps();

            // Prevent double distribusi untuk bulan yang sama
            $table->unique(['savings_id', 'period_start'], 'savings_profit_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saving_profits');
    }
};