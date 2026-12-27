<?php

namespace App\Services;

use App\Models\LoanInstallment;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardService
{
    public function getExecutiveSummary($year)
    {
        return [
            'kpi' => $this->kpi($year),
            'monthly_savings' => $this->monthlySavings($year),
            'monthly_loans' => $this->monthlyLoans($year),
            'cashflow' => $this->cashflow($year),
            'loan_status' => $this->loanStatus(),
            'portfolio_summary' => $this->portfolioSummary(), // tambahan baru
            'aging' => $this->agingBuckets() // tambahan baru
        ];
    }

    private function kpi($year)
    {
        return [
            'total_assets' => DB::table('monthly_summaries')
                ->where('year', $year)
                ->sum('total_assets'),

            'total_savings' => DB::table('monthly_summaries')
                ->where('year', $year)
                ->sum('total_savings'),

            'total_active_loans' => DB::table('monthly_summaries')
                ->where('year', $year)
                ->sum('total_loans'),

            'shu_running' => DB::table('monthly_summaries')
                ->where('year', $year)
                ->sum('shu'),

            'npl_ratio' => DB::table('monthly_summaries')
                ->where('year', $year)
                ->avg('npl_ratio')
        ];
    }

    private function monthlySavings($year)
    {
        return DB::table('monthly_summaries')
            ->where('year', $year)
            ->orderBy('month')
            ->pluck('total_savings');
    }

    private function monthlyLoans($year)
    {
        return DB::table('monthly_summaries')
            ->where('year', $year)
            ->orderBy('month')
            ->pluck('total_loans');
    }

    private function cashflow($year)
    {
        return DB::table('monthly_summaries')
            ->where('year', $year)
            ->orderBy('month')
            ->pluck('net_cashflow');
    }

    private function loanStatus()
    {
        return DB::table('loans')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
    }

    /*
    |--------------------------------------------------------------------------
    | PORTFOLIO REAL-TIME MONITORING (TAMBAHAN TANPA MERUSAK LAMA)
    |--------------------------------------------------------------------------
    */

    private function portfolioSummary()
    {
        return [
            'total_outstanding' => DB::table('loans')
                ->whereIn('status', ['active', 'overdue'])
                ->sum(DB::raw('remaining_principal + remaining_interest')),

            'total_overdue_amount' => DB::table('loan_installments')
                ->where('status', 'overdue')
                ->sum(DB::raw('
                    (principal_amount - paid_principal)
                    + (interest_amount - paid_interest)
                    + penalty_amount
                ')),

            'total_penalty_accrued' => DB::table('loan_installments')
                ->sum('penalty_amount'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | AGING REPORT (RISIKO KREDIT)
    |--------------------------------------------------------------------------
    */

    private function agingBuckets()
    {
        $today = Carbon::today()->toDateString();

        return [
            '1_30_days' => $this->agingRange(1, 30, $today),
            '31_60_days' => $this->agingRange(31, 60, $today),
            '61_90_days' => $this->agingRange(61, 90, $today),
            'over_90_days' => $this->agingRange(91, 9999, $today),
        ];
    }

    private function agingRange($min, $max, $today)
    {
        return DB::table('loan_installments')
            ->where('status', 'overdue')
            ->whereBetween(
                DB::raw("DATEDIFF('$today', due_date)"),
                [$min, $max]
            )
            ->sum(DB::raw('
                (principal_amount - paid_principal)
                + (interest_amount - paid_interest)
                + penalty_amount
            '));
    }

    public function calculateNplRatio(): float
    {
        $totalOutstanding = \DB::table('loan_installments')
            ->selectRaw('SUM(principal_amount - paid_principal) as total')
            ->value('total') ?? 0;

        if ($totalOutstanding <= 0) {
            return 0;
        }

        $overdueOutstanding = \DB::table('loan_installments')
            ->where('status', LoanInstallment::STATUS_OVERDUE)
            ->selectRaw('SUM(principal_amount - paid_principal) as total')
            ->value('total') ?? 0;

        return round(
            ($overdueOutstanding / $totalOutstanding) * 100,
            2
        );
    }

    public function calculateRealtimeNpl(): float
    {
        $totals = DB::table('loan_installments')
            ->selectRaw("
                SUM(principal_amount - paid_principal) as total_outstanding,
                SUM(
                    CASE 
                        WHEN status = ? 
                        THEN (principal_amount - paid_principal) 
                        ELSE 0 
                    END
                ) as overdue_outstanding
            ", [LoanInstallment::STATUS_OVERDUE])
            ->first();

        $totalOutstanding = (float) ($totals->total_outstanding ?? 0);
        $overdueOutstanding = (float) ($totals->overdue_outstanding ?? 0);

        if ($totalOutstanding <= 0) {
            return 0;
        }

        return round(($overdueOutstanding / $totalOutstanding) * 100, 2);
    }
}