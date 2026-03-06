<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Savings;
use App\Models\Loan;

class DashboardApiController extends Controller
{
    // =========================
    // SUMMARY KPI
    // =========================
    public function summary()
    {
        $year = request('year', now()->year);
        $prevYear = $year - 1;

        // ================= CURRENT YEAR =================
        $totalSavings = Savings::whereYear('created_at', $year)->sum('balance');
        $totalInterest = Loan::whereYear('created_at', $year)->sum('total_interest');

        $totalActiveLoans = Loan::whereYear('created_at', $year)
            ->where('status','approved')
            ->count();

        $totalOutstanding = Loan::whereYear('created_at', $year)
            ->where('status','approved')
            ->get()
            ->sum(fn($loan) => $loan->remaining_principal + $loan->remaining_interest);

        $totalOverdue = Loan::whereYear('created_at', $year)
            ->where('status','overdue')
            ->get()
            ->sum(fn($loan) => $loan->remaining_principal + $loan->remaining_interest);

        $totalActiveLoanAmount = Loan::whereYear('created_at', $year)
            ->where('status','approved')
            ->sum('principal');

        $totalAssets = $totalSavings + $totalInterest;

        $npl = $totalActiveLoanAmount > 0
            ? ($totalOverdue / $totalActiveLoanAmount) * 100
            : 0;

        $shu = $totalInterest;

        // ================= PREVIOUS YEAR =================
        $prevSavings = Savings::whereYear('created_at', $prevYear)->sum('balance');
        $prevInterest = Loan::whereYear('created_at', $prevYear)->sum('total_interest');
        $prevAssets = $prevSavings + $prevInterest;

        // ================= GROWTH =================
        $assetGrowth = $prevAssets > 0
            ? (($totalAssets - $prevAssets) / $prevAssets) * 100
            : 0;

        $savingsGrowth = $prevSavings > 0
            ? (($totalSavings - $prevSavings) / $prevSavings) * 100
            : 0;

        return response()->json([
            'total_assets' => $totalAssets,
            'total_assets_growth' => round($assetGrowth,2),

            'total_savings' => $totalSavings,
            'total_savings_growth' => round($savingsGrowth,2),

            'total_active_loans' => $totalActiveLoans,
            'outstanding' => $totalOutstanding,
            'shu' => $shu,
            'npl' => round($npl,2),
        ]);
    }

    // =========================
    // LOAN STATUS PIE CHART
    // =========================
    public function loanStatusChart()
    {
        $year = request('year', now()->year);

        $statuses = Loan::whereYear('created_at', $year)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $data = $statuses->map(function ($item) {
            return [
                'label' => ucfirst($item->status),
                'value' => $item->total
            ];
        });

        return response()->json($data);
    }

    // =========================
    // INCOME DISTRIBUTION PIE
    // =========================
    public function incomeDistribution()
    {
        $year = request('year', now()->year);

        $data = Loan::whereYear('created_at', $year)
            ->selectRaw('status, SUM(principal) as total')
            ->groupBy('status')
            ->get();

        return response()->json(
            $data->map(function ($item) {
                return [
                    'label' => $item->status,
                    'value' => $item->total
                ];
            })
        );
    }

    // =========================
    // TOP LOANS
    // =========================
    public function topLoans()
    {
        $year = request('year', now()->year);

        $loans = Loan::with('user')
            ->whereYear('created_at', $year)
            ->where('status', 'approved')
            ->orderByDesc('principal')
            ->limit(5)
            ->get()
            ->map(function ($loan) {
                return [
                    'member_name' => $loan->user->name ?? '-',
                    'principal'   => $loan->principal,
                    'status'      => ucfirst($loan->status),
                    'created_at'  => $loan->created_at->format('Y-m-d')
                ];
            });

        return response()->json($loans);
    }

    // =========================
    // MONTHLY LOANS (LINE)
    // =========================
    public function monthlyLoans()
    {
        $year = request('year', now()->year);

        $data = Loan::selectRaw('MONTH(created_at) as month, SUM(principal) as total')
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return response()->json($data);
    }

    // =========================
    // MONTHLY SAVINGS (LINE)
    // =========================
    public function monthlySavings()
    {
        $year = request('year', now()->year);

        $data = Savings::selectRaw('MONTH(created_at) as month, SUM(balance) as total')
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return response()->json($data);
    }

    // =========================
    // TOP MEMBERS
    // =========================
    public function topMembers()
    {
        $year = request('year', now()->year);

        $members = \DB::table('loans')
            ->whereYear('loans.created_at', $year)
            ->join('users', 'loans.user_id', '=', 'users.id')
            ->select(
                'users.name',
                \DB::raw('SUM(loans.principal) as total_loan')
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_loan')
            ->limit(5)
            ->get();

        return response()->json($members);
    }
    // =========================
    // ASSET TREND (LINE)
    // =========================
    public function assetTrend()
    {
        $year = request('year', now()->year);

        $savings = \App\Models\Savings::selectRaw('MONTH(created_at) as month, SUM(balance) as total')
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        $interest = \App\Models\Loan::selectRaw('MONTH(created_at) as month, SUM(total_interest) as total')
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        $result = [];

        for ($m = 1; $m <= 12; $m++) {
            $result[] = [
                'month' => $m,
                'total' => ($savings[$m] ?? 0) + ($interest[$m] ?? 0)
            ];
        }

        return response()->json($result);
    }
}