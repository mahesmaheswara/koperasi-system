<?php

use App\Services\Ledger\ChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembukuan double-entry: daftar akun, jurnal, baris jurnal, tahun buku.
 * Jurnal bersifat tetap (tidak diubah/dihapus); koreksi memakai jurnal pembalik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('key', 40)->nullable()->unique();
            $t->string('name', 120);
            $t->string('type', 10);          // asset | liability | equity | revenue | expense
            $t->string('normal', 6);         // debit | credit
            $t->boolean('is_custom')->default(false);   // bukan dari workbook
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('journals', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->date('date')->index();
            $t->string('type', 10)->index();             // BKM | BKK | JU | OPEN | AUTO | CLOSING
            $t->string('description', 255);
            $t->string('source_key', 80)->nullable()->unique();   // idempotensi posting otomatis
            $t->string('source_type', 120)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->unsignedBigInteger('reversal_of')->nullable()->index();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();

            $t->index(['source_type', 'source_id']);
        });

        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained()->restrictOnDelete();
            $t->foreignId('account_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('debit')->default(0);
            $t->unsignedBigInteger('credit')->default(0);
            $t->string('memo', 255)->nullable();
            $t->timestamps();

            $t->index('account_id');
        });

        Schema::create('fiscal_years', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year')->unique();
            $t->string('status', 10)->default('open');   // open | closed
            $t->timestamp('closed_at')->nullable();
            $t->unsignedBigInteger('closed_by')->nullable();
            $t->unsignedBigInteger('closing_journal_id')->nullable();
            $t->timestamps();
        });

        ChartOfAccounts::sync();
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('accounts');
    }
};
