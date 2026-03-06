<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE loans
            MODIFY status ENUM(
                'pending',
                'active',
                'overdue',
                'completed',
                'rejected',
                'defaulted'
            ) NOT NULL DEFAULT 'pending'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE loans
            MODIFY status ENUM(
                'pending',
                'approved',
                'rejected',
                'active',
                'completed'
            ) NOT NULL DEFAULT 'pending'
        ");
    }
};
