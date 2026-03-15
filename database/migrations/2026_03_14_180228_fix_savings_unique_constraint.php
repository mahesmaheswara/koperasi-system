<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Set null/empty type → sukarela
        DB::table('savings')
            ->where(function($q) {
                $q->whereNull('type')->orWhere('type', '');
            })
            ->update(['type' => 'sukarela']);

        // 2. Handle duplikat: merge saldo, hapus baris duplikat
        //    Untuk setiap (user_id, type) yang duplikat:
        //    - Simpan saldo total ke baris dengan id terkecil
        //    - Hapus baris duplikat lainnya
        $duplicates = DB::select("
            SELECT user_id, type, COUNT(*) as cnt
            FROM savings
            GROUP BY user_id, type
            HAVING cnt > 1
        ");

        foreach ($duplicates as $dup) {
            // Ambil semua baris duplikat untuk user+type ini
            $rows = DB::table('savings')
                ->where('user_id', $dup->user_id)
                ->where('type', $dup->type)
                ->orderBy('id')
                ->get();

            if ($rows->count() <= 1) continue;

            // Total saldo dari semua baris duplikat
            $totalBalance = $rows->sum('balance');

            // Keep baris pertama (id terkecil), update saldonya
            $keepId = $rows->first()->id;
            DB::table('savings')
                ->where('id', $keepId)
                ->update(['balance' => $totalBalance]);

            // Hapus baris duplikat lainnya
            $deleteIds = $rows->skip(1)->pluck('id')->toArray();
            DB::table('savings')->whereIn('id', $deleteIds)->delete();
        }

        // 3. Tambah composite unique constraint
        $exists = DB::select(
            "SHOW INDEX FROM savings WHERE Key_name = 'savings_user_type_unique'"
        );

        if (empty($exists)) {
            Schema::table('savings', function (Blueprint $table) {
                $table->unique(['user_id', 'type'], 'savings_user_type_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            try {
                $table->dropUnique('savings_user_type_unique');
            } catch (\Throwable $e) {}
        });
    }
};