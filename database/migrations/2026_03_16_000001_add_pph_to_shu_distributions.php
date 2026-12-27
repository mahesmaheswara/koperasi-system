<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shu_distributions', function (Blueprint $table) {
            // PPh SHU — sesuai UU PPh Pasal 4 ayat 2 (koperasi)
            $table->decimal('pph_rate',   5, 2)->default(10.00)->after('shu_total');   // % default 10%
            $table->decimal('pph_amount', 15, 2)->default(0)->after('pph_rate');       // shu_total × pph_rate / 100
            $table->decimal('shu_net',    15, 2)->default(0)->after('pph_amount');     // shu_total − pph_amount
        });

        // Backfill data existing: hitung pph & shu_net untuk distribusi yang sudah ada
        DB::statement("
            UPDATE shu_distributions
            SET
                pph_rate   = 10.00,
                pph_amount = ROUND(shu_total * 10.00 / 100, 2),
                shu_net    = ROUND(shu_total - (shu_total * 10.00 / 100), 2)
            WHERE shu_total > 0
        ");
    }

    public function down(): void
    {
        Schema::table('shu_distributions', function (Blueprint $table) {
            $table->dropColumn(['pph_rate', 'pph_amount', 'shu_net']);
        });
    }
};