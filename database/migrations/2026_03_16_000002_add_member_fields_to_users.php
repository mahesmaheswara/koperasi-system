<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('no_hp', 20)->nullable()->after('email');
            $table->string('alamat')->nullable()->after('no_hp');
            $table->date('tanggal_lahir')->nullable()->after('alamat');
            $table->date('tanggal_bergabung')->nullable()->after('tanggal_lahir');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['no_hp', 'alamat', 'tanggal_lahir', 'tanggal_bergabung']);
        });
    }
};