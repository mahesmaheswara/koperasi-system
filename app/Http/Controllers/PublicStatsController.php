<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Savings;
use App\Models\SavingProfit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PublicStatsController extends Controller
{
    public function stats(): JsonResponse
    {
        try {
            $totalSimpanan = (float) Savings::sum('balance');
            $totalPinjaman = (float) Loan::whereIn('status', ['active','overdue'])
                ->sum(DB::raw('remaining_principal + remaining_interest'));
            $totalAnggota  = User::where('role','member')->where('is_active',true)->count();

            // NPL sederhana
            $totalOutstanding = (float) Loan::whereIn('status',['active','overdue'])
                ->sum('remaining_principal');
            $totalOverdue = (float) Loan::where('status','overdue')
                ->sum('remaining_principal');
            $npl = $totalOutstanding > 0
                ? round($totalOverdue / $totalOutstanding * 100, 2)
                : 0;

            // Bagi hasil terakhir
            $lastProfit = SavingProfit::where('status','distributed')
                ->orderBy('period_start','desc')->first();
            $lastBagiHasil = $lastProfit
                ? (float) SavingProfit::where('period_start', $lastProfit->period_start)
                    ->where('status','distributed')->sum('profit_amount')
                : 0;
            $lastBagiHasilLabel = $lastProfit
                ? Carbon::parse($lastProfit->period_start)->format('M Y')
                : '-';

            // Simpanan per jenis
            $simpananByType = Savings::selectRaw('type, SUM(balance) as total')
                ->groupBy('type')->pluck('total','type');

            // Pinjaman dicairkan 6 bulan terakhir
            $loanTrend = Loan::selectRaw(
                'YEAR(approved_at) as y, MONTH(approved_at) as m, SUM(principal) as total'
            )
            ->whereNotNull('approved_at')
            ->where('approved_at','>=', Carbon::now()->subMonths(6))
            ->groupBy('y','m')
            ->orderBy('y')->orderBy('m')
            ->get()
            ->map(fn($r) => [
                'label' => Carbon::create($r->y, $r->m)->format('M Y'),
                'value' => (float) $r->total,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'total_simpanan'       => $totalSimpanan,
                    'total_pinjaman'       => $totalPinjaman,
                    'total_anggota'        => $totalAnggota,
                    'npl_ratio'            => $npl,
                    'last_bagi_hasil'      => $lastBagiHasil,
                    'last_bagi_hasil_label'=> $lastBagiHasilLabel,
                    'simpanan_pokok'       => (float)($simpananByType['pokok']    ?? 0),
                    'simpanan_wajib'       => (float)($simpananByType['wajib']    ?? 0),
                    'simpanan_sukarela'    => (float)($simpananByType['sukarela'] ?? 0),
                    'loan_trend'           => $loanTrend,
                    'updated_at'           => now()->format('d M Y, H:i'),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }
}