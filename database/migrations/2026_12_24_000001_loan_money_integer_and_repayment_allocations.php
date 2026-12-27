<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alur pinjaman & pelunasan:
 *  - semua nominal pinjaman menjadi integer Rupiah (tanpa desimal)
 *  - loans.completed_at (sebelumnya dipakai kode tapi kolomnya tidak ada)
 *  - loans.rounding_adjustment / settlement_discount
 *  - payments.payment_method (sebelumnya divalidasi tapi tidak disimpan)
 *  - payment_allocations: rincian jasa/pokok per angsuran untuk setiap pembayaran
 */
return new class extends Migration
{
    private array $loanCols        = ['principal', 'total_interest', 'total_payable', 'remaining_principal', 'remaining_interest'];
    private array $installmentCols = ['principal_amount', 'interest_amount', 'total_amount', 'paid_principal', 'paid_interest', 'penalty_amount'];

    public function up(): void
    {
        // 1) Bulatkan data lama dulu agar konversi tidak memotong sembarangan.
        foreach ($this->loanCols as $c) {
            DB::table('loans')->whereNotNull($c)->update([$c => DB::raw("ROUND($c)")]);
        }
        foreach ($this->installmentCols as $c) {
            DB::table('loan_installments')->update([$c => DB::raw("ROUND($c)")]);
        }
        DB::table('payments')->update(['amount' => DB::raw('ROUND(amount)')]);

        // 2) decimal(15,2) -> unsigned bigint.
        Schema::table('loans', function (Blueprint $t) {
            $t->unsignedBigInteger('principal')->default(0)->change();
            $t->unsignedBigInteger('total_interest')->nullable()->change();
            $t->unsignedBigInteger('total_payable')->nullable()->change();
            $t->unsignedBigInteger('remaining_principal')->default(0)->change();
            $t->unsignedBigInteger('remaining_interest')->default(0)->change();
        });

        Schema::table('loan_installments', function (Blueprint $t) {
            $t->unsignedBigInteger('principal_amount')->change();
            $t->unsignedBigInteger('interest_amount')->change();
            $t->unsignedBigInteger('total_amount')->change();
            $t->unsignedBigInteger('paid_principal')->default(0)->change();
            $t->unsignedBigInteger('paid_interest')->default(0)->change();
            $t->unsignedBigInteger('penalty_amount')->default(0)->change();
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->unsignedBigInteger('amount')->change();
        });

        // 3) Kolom baru.
        Schema::table('loans', function (Blueprint $t) {
            $t->unsignedInteger('rounding_adjustment')->default(0)->after('total_payable');
            $t->unsignedBigInteger('settlement_discount')->default(0)->after('rounding_adjustment');
            $t->timestamp('completed_at')->nullable()->after('approved_at');
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->string('payment_method', 50)->nullable()->after('payment_type');
        });

        // 4) Rincian alokasi pembayaran.
        Schema::create('payment_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('loan_installment_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('interest_paid')->default(0);
            $t->unsignedBigInteger('principal_paid')->default(0);
            $t->timestamps();

            $t->index(['payment_id', 'loan_installment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');

        Schema::table('payments', function (Blueprint $t) {
            $t->dropColumn('payment_method');
        });

        Schema::table('loans', function (Blueprint $t) {
            $t->dropColumn(['rounding_adjustment', 'settlement_discount', 'completed_at']);
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->decimal('amount', 15, 2)->change();
        });

        Schema::table('loan_installments', function (Blueprint $t) {
            $t->decimal('principal_amount', 15, 2)->change();
            $t->decimal('interest_amount', 15, 2)->change();
            $t->decimal('total_amount', 15, 2)->change();
            $t->decimal('paid_principal', 15, 2)->default(0)->change();
            $t->decimal('paid_interest', 15, 2)->default(0)->change();
            $t->decimal('penalty_amount', 15, 2)->default(0)->change();
        });

        Schema::table('loans', function (Blueprint $t) {
            $t->decimal('principal', 15, 2)->default(0)->change();
            $t->decimal('total_interest', 15, 2)->nullable()->change();
            $t->decimal('total_payable', 15, 2)->nullable()->change();
            $t->decimal('remaining_principal', 15, 2)->default(0)->change();
            $t->decimal('remaining_interest', 15, 2)->default(0)->change();
        });
    }
};
