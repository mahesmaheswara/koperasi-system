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
        Schema::create('saving_transactions', function (Blueprint $table) {
            $table->id();

            // Hubungan ke savings (saldo)
            $table->foreignId('savings_id')
                ->constrained('savings') // pastikan tabel savings ada
                ->cascadeOnDelete();

            // Hubungan ke user yang memiliki transaksi
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Opsional: siapa yang membuat transaksi (misal admin)
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Jenis transaksi
            $table->enum('type', ['deposit', 'withdrawal', 'adjustment'])->index();

            // Nominal dan deskripsi
            $table->decimal('amount', 15, 2);
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saving_transactions');
    }
};