<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom users.is_active dipakai kode (login, daftar anggota aktif, SHU, nonaktifkan anggota)
 * dan oleh migration 2026_03_17_add_status_and_verifications (->after('is_active')),
 * tetapi tidak dibuat oleh migration mana pun sejak create_users_table disederhanakan.
 * Migration ini harus berjalan SEBELUM 2026_03_17, dan aman dijalankan di database
 * yang sudah punya kolomnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'is_active')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
