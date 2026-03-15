<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | Tabel rate bagi hasil simpanan sukarela per periode
    | Rate bisa berubah tiap periode — disimpan sebagai history
    |--------------------------------------------------------------------------
    */
    public function up(): void
    {
        Schema::create('saving_rates', function (Blueprint $table) {
            $table->id();

            // Hanya untuk sukarela — pokok & wajib tidak ada bagi hasil
            $table->enum('saving_type', ['sukarela'])->default('sukarela');

            // Rate tahunan dalam persen, misal 6.00 = 6% per tahun
            $table->decimal('rate_percent', 5, 2);

            // Periode berlaku
            $table->date('period_start');
            $table->date('period_end')->nullable(); // null = masih aktif

            // Siapa yang set rate ini
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saving_rates');
    }
};