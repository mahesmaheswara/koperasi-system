<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | Tambah monthly_amount ke tabel savings
    | Hanya relevan untuk type = sukarela
    | Ini adalah nominal kesepakatan anggota per bulan (bisa 0 = belum deal)
    |--------------------------------------------------------------------------
    */
    public function up(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            $table->decimal('monthly_amount', 15, 2)
                  ->default(0)
                  ->after('balance')
                  ->comment('Nominal setoran bulanan yang disepakati (khusus sukarela)');
        });
    }

    public function down(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            $table->dropColumn('monthly_amount');
        });
    }
};