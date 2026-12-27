<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Savings;
use App\Models\SavingTransaction;
use App\Models\Payment;
use App\Services\SavingService;
use App\Services\LoanService;
use App\Services\Loan\RepaymentService;

class UltraDemo extends Command
{
    protected $signature = 'demo:ultra';

    protected $description = 'Run Ultra Demo Simulation';

    public function handle()
    {
        $this->info("🚀 ULTRA DEMO START");

        $this->cleanDemoData();

        $users = $this->createUsers();

        $this->depositSavings($users);

        $loans = $this->createLoans($users);

        $this->approveLoans($loans);

        $this->simulatePayments($loans);

        $this->injectPenalties();

        $this->generateReport();

        $this->info("✅ ULTRA DEMO FINISHED");
    }

    private function cleanDemoData()
    {
        $this->info("🧹 Cleaning demo data...");

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('payments')->truncate();
        DB::table('loan_installments')->truncate();
        DB::table('loans')->truncate();
        DB::table('saving_transactions')->truncate();
        DB::table('savings')->truncate();

        User::where('email','like','demo%@mail.com')->delete();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    private function createUsers()
    {
        $this->info("👥 Creating users...");

        $users = collect();

        for ($i = 1; $i <= 5; $i++) {

            $user = User::create([
                'name' => "Demo User $i",
                'email' => "demo{$i}_" . time() . "@mail.com",
                'password' => bcrypt('123456'),
                'role' => 'member'
            ]);

            $users->push($user);
        }

        return $users;
    }

    private function depositSavings($users)
    {
        $this->info("💰 Generating savings deposits...");

        foreach ($users as $user) {

            SavingService::deposit(
                $user->id,
                rand(200000, 1000000),
                "Initial member deposit"
            );
        }
    }

    private function createLoans($users)
    {
        $this->info("🏦 Creating loans...");

        $loans = collect();

        foreach ($users as $user) {

            $loan = LoanService::createLoan(
                $user->id,
                rand(3000000, 10000000),
                12,
                12
            );

            $loans->push($loan);
        }

        return $loans;
    }

    private function approveLoans($loans)
    {
        $this->info("✅ Approving loans...");

        foreach ($loans as $loan) {

            LoanService::approveLoan($loan->id, 1);
        }
    }

    private function simulatePayments($loans)
    {
        $this->info("💳 Simulating 3 months payments...");

        foreach ($loans as $loan) {

            $loan->load('installments');

            $installments = $loan->installments->take(3);

            foreach ($installments as $installment) {

                app(RepaymentService::class)->pay(
                    $loan->id,
                    (int) $installment->total_amount
                );
            }
        }
    }

    private function injectPenalties()
    {
        $this->info("⚠️ Injecting late penalties...");

        $lateInstallments = LoanInstallment::where('status','unpaid')
            ->take(3)
            ->get();

        foreach ($lateInstallments as $installment) {

            $installment->penalty_amount = 50000;
            $installment->save();
        }
    }

    private function generateReport()
    {
        $this->info("📊 Generating financial report...");

        $totalSavings = SavingTransaction::where('type','deposit')->sum('amount');

        $totalWithdraw = SavingTransaction::where('type','withdrawal')->sum('amount');

        $totalLoans = Loan::sum('principal');

        $totalPayments = Payment::sum('amount');

        $this->line(" ");
        $this->line("===== KOPERASI REPORT =====");

        $this->line("Total Savings Deposits : Rp " . number_format($totalSavings));
        $this->line("Total Withdrawals      : Rp " . number_format($totalWithdraw));
        $this->line("Total Loans Issued     : Rp " . number_format($totalLoans));
        $this->line("Total Payments         : Rp " . number_format($totalPayments));

        $this->line("===========================");
    }
}