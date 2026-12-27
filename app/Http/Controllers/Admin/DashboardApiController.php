<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Savings;
use App\Models\SavingProfit;
use App\Models\SavingTransaction;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardApiController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /*
    |--------------------------------------------------------------------------
    | SUMMARY — 6 kartu KPI
    |--------------------------------------------------------------------------
    */
    public function summary(Request $request): JsonResponse
    {
        $year = $request->get('year', Carbon::now()->year);

        try {
            // 1. Total Simpanan
            $totalSimpanan = (float) Savings::sum('balance');

            // 2. Total Pinjaman Outstanding (aktif + overdue)
            $totalPinjaman = (float) Loan::whereIn('status', ['active', 'overdue'])
                ->sum(DB::raw('remaining_principal + remaining_interest'));

            // 3. Total Anggota
            $totalAnggota   = User::where('role', 'member')->count();
            $aktifAnggota   = User::where('role', 'member')->where('is_active', true)->count();
            $nonaktifAnggota = $totalAnggota - $aktifAnggota;

            // 4. Bagi Hasil — tampilkan bulan ini, atau bulan terakhir yang ada distribusi
            $currentMonth = Carbon::now()->startOfMonth()->toDateString();

            // Cek apakah bulan ini sudah ada distribusi
            $bajgiHasilBulanIni = (float) SavingProfit::where('period_start', $currentMonth)
                ->where('status', 'distributed')
                ->sum('profit_amount');

            $bajgiHasilPending = SavingProfit::where('period_start', $currentMonth)
                ->where('status', 'pending')->count() > 0;

            // Fallback: jika bulan ini belum ada, ambil bulan terakhir yang sudah didistribusi
            $bajgiHasilLabel = Carbon::now()->format('M Y');
            if ($bajgiHasilBulanIni <= 0 && !$bajgiHasilPending) {
                $lastProfit = SavingProfit::where('status', 'distributed')
                    ->orderBy('period_start', 'desc')
                    ->first();
                if ($lastProfit) {
                    $bajgiHasilBulanIni = (float) SavingProfit::where('period_start', $lastProfit->period_start)
                        ->where('status', 'distributed')
                        ->sum('profit_amount');
                    $bajgiHasilLabel = Carbon::parse($lastProfit->period_start)->format('M Y');
                }
            }

            // 5. NPL Ratio
            $nplRatio = $this->dashboardService->calculateRealtimeNpl();

            // 6. Total Overdue
            $totalOverdue = (float) LoanInstallment::where('status', 'overdue')
                ->sum(DB::raw('(principal_amount-paid_principal)+(interest_amount-paid_interest)+penalty_amount'));

            // Pinjaman pending untuk notif dot
            $pinjamanPending = Loan::where('status', 'pending')->count();

            return response()->json([
                'success' => true,
                'data'    => [
                    'total_simpanan'      => $totalSimpanan,
                    'total_pinjaman'      => $totalPinjaman,
                    'total_anggota'       => $totalAnggota,
                    'aktif_anggota'       => $aktifAnggota,
                    'nonaktif_anggota'    => $nonaktifAnggota,
                    'bagi_hasil_bulan_ini'=> $bajgiHasilBulanIni,
                    'bagi_hasil_label'    => $bajgiHasilLabel,
                    'bagi_hasil_pending'  => $bajgiHasilPending,
                    'npl_ratio'           => $nplRatio,
                    'total_overdue'       => $totalOverdue,
                    'pinjaman_pending'    => $pinjamanPending,
                ],
            ]);

        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INSIGHT CHART — chart per kartu
    |--------------------------------------------------------------------------
    */
    public function insightChart(Request $request): JsonResponse
    {
        $year = $request->get('year', Carbon::now()->year);
        $card = $request->get('card', 'total_simpanan');

        try {
            $labels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
            $data   = array_fill(0, 12, 0);
            $type   = 'bar'; // default chart type

            switch ($card) {

                case 'total_simpanan':
                    $rows = SavingTransaction::selectRaw('MONTH(created_at) as m, SUM(amount) as total')
                        ->where('type','deposit')->whereYear('created_at',$year)
                        ->groupBy('m')->pluck('total','m');
                    foreach ($rows as $m=>$v) $data[$m-1]=(float)$v;
                    $label='Setoran Simpanan'; $color='#10b981';
                    break;

                case 'total_pinjaman':
                    // Auto-fallback: jika tahun dipilih tidak ada data, cari tahun yang ada data
                    $rows = Loan::selectRaw('MONTH(approved_at) as m, SUM(principal) as total')
                        ->whereYear('approved_at', $year)->whereNotNull('approved_at')
                        ->groupBy('m')->pluck('total', 'm');

                    // Kalau kosong, cari tahun paling baru yang ada data
                    if ($rows->isEmpty()) {
                        $latestYear = Loan::whereNotNull('approved_at')
                            ->selectRaw('YEAR(approved_at) as y')
                            ->groupBy('y')
                            ->orderBy('y', 'desc')
                            ->value('y');
                        if ($latestYear) {
                            $year = $latestYear;
                            $rows = Loan::selectRaw('MONTH(approved_at) as m, SUM(principal) as total')
                                ->whereYear('approved_at', $year)->whereNotNull('approved_at')
                                ->groupBy('m')->pluck('total', 'm');
                        }
                    }
                    foreach ($rows as $m=>$v) $data[$m-1]=(float)$v;
                    $label='Pinjaman Dicairkan (' . $year . ')'; $color='#1a56db';
                    break;

                case 'total_anggota':
                    // Donut: aktif vs non-aktif — return special format
                    $aktif    = User::where('role','member')->where('is_active',true)->count();
                    $nonaktif = User::where('role','member')->where('is_active',false)->count();
                    return response()->json([
                        'success' => true,
                        'data'    => [
                            'chart_type' => 'doughnut',
                            'labels'     => ['Aktif','Non-aktif'],
                            'values'     => [$aktif, $nonaktif],
                            'colors'     => ['#10b981','#ef4444'],
                            'label'      => 'Status Anggota',
                            'color'      => '#10b981',
                            'year'       => (int)$year,
                            'stats'      => [
                                'total'   => $aktif + $nonaktif,
                                'aktif'   => $aktif,
                                'nonaktif'=> $nonaktif,
                            ],
                        ],
                    ]);

                case 'bagi_hasil_bulan_ini':
                    $rows = SavingProfit::selectRaw('MONTH(period_start) as m, SUM(profit_amount) as total')
                        ->where('status','distributed')->whereYear('period_start',$year)
                        ->groupBy('m')->pluck('total','m');
                    foreach ($rows as $m=>$v) $data[$m-1]=(float)$v;
                    $label='Bagi Hasil Didistribusikan'; $color='#8b5cf6';
                    break;

                case 'npl_ratio':
                    $type = 'line';
                    for ($m=1;$m<=12;$m++) {
                        $end = Carbon::create($year,$m)->endOfMonth();
                        if ($end->isFuture()) break;
                        $total = DB::table('loan_installments')
                            ->where('due_date','<=',$end)->sum(DB::raw('principal_amount-paid_principal'));
                        $overdue = DB::table('loan_installments')
                            ->where('status','overdue')->where('due_date','<=',$end)
                            ->sum(DB::raw('principal_amount-paid_principal'));
                        $data[$m-1] = $total>0 ? round(($overdue/$total)*100,2) : 0;
                    }
                    $label='NPL Ratio (%)'; $color='#ef4444';
                    break;

                case 'total_overdue':
                    $rows = LoanInstallment::selectRaw('MONTH(due_date) as m, SUM(principal_amount-paid_principal+interest_amount-paid_interest+penalty_amount) as total')
                        ->where('status','overdue')->whereYear('due_date',$year)
                        ->groupBy('m')->pluck('total','m');
                    foreach ($rows as $m=>$v) $data[$m-1]=(float)$v;
                    $label='Tagihan Overdue'; $color='#ef4444';
                    break;

                default:
                    $label='-'; $color='#94a3b8';
            }

            return response()->json([
                'success' => true,
                'data'    => [
                    'chart_type' => $type,
                    'labels'     => $labels,
                    'values'     => $data,
                    'label'      => $label,
                    'color'      => $color,
                    'year'       => (int)$year,
                ],
            ]);

        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FINANCIAL CHART
    |--------------------------------------------------------------------------
    */
    public function financialChart(Request $request): JsonResponse
    {
        $year = $request->get('year', Carbon::now()->year);
        try {
            // Auto-fallback: jika tidak ada pinjaman di tahun ini, pakai tahun terakhir yang ada data
            $hasLoans = Loan::whereNotNull('approved_at')->whereYear('approved_at', $year)->exists();
            if (!$hasLoans) {
                $latestYear = Loan::whereNotNull('approved_at')
                    ->selectRaw('YEAR(approved_at) as y')
                    ->groupBy('y')
                    ->orderBy('y', 'desc')
                    ->value('y');
                if ($latestYear) $year = $latestYear;
            }

            $monthlySavings = SavingTransaction::selectRaw('MONTH(created_at) as month, SUM(amount) as total')
                ->where('type','deposit')->whereYear('created_at',$year)
                ->groupBy('month')->pluck('total','month');

            $monthlyLoans = Loan::selectRaw('MONTH(approved_at) as month, SUM(principal) as total')
                ->whereYear('approved_at',$year)->whereNotNull('approved_at')
                ->groupBy('month')->pluck('total','month');

            $monthlyPayments = DB::table('payments')
                ->selectRaw('MONTH(payment_date) as month, SUM(amount) as total')
                ->whereYear('payment_date',$year)->groupBy('month')->pluck('total','month');

            $mn=[1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agt',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
            $labels=$savings=$loans=$payments=[];
            for($m=1;$m<=12;$m++){
                $labels[]=(string)$mn[$m];
                $savings[]=(float)($monthlySavings[$m]??0);
                $loans[]=(float)($monthlyLoans[$m]??0);
                $payments[]=(float)($monthlyPayments[$m]??0);
            }

            return response()->json(['success'=>true,'data'=>compact('labels','savings','loans','payments')+['year'=>(int)$year]]);
        } catch(\Throwable $e){ return $this->errorResponse($e); }
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN STATUS
    |--------------------------------------------------------------------------
    */
    public function loanStatus(): JsonResponse
    {
        try {
            $statuses = Loan::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
            $data=[];
            foreach(['pending','active','overdue','completed','defaulted'] as $s) $data[$s]=(int)($statuses[$s]??0);
            return response()->json(['success'=>true,'data'=>$data]);
        } catch(\Throwable $e){ return $this->errorResponse($e); }
    }

    /*
    |--------------------------------------------------------------------------
    | ONLINE REQUESTS — Pengajuan pinjaman pending
    |--------------------------------------------------------------------------
    */
    public function onlineRequests(Request $request): JsonResponse
    {
        try {
            $requests = Loan::with(['user:id,name,email'])
                ->where('status', Loan::STATUS_PENDING)
                ->orderBy('created_at','desc')
                ->paginate($request->get('per_page',10));

            $items = $requests->map(fn($loan) => [
                'id'         => $loan->id,
                'anggota'    => $loan->user?->name   ?? '-',
                'user_id'    => $loan->user_id,
                'email'      => $loan->user?->email  ?? '-',
                'principal'  => (float)$loan->principal,
                'tenor'      => $loan->tenor_months.' bulan',
                'bunga'      => $loan->interest_rate.'%',
                'total_bayar'=> (float)$loan->total_payable,
                'status'     => $loan->status,
                'created_at' => $loan->created_at?->format('d M Y'),
                'url_show'   => "/admin/pinjaman/{$loan->id}",
                'url_approve'=> "/admin/pinjaman/{$loan->id}/approve",
                'url_reject' => "/admin/pinjaman/{$loan->id}/reject",
            ]);

            return response()->json([
                'success'=>true,'data'=>$items,
                'total'=>$requests->total(),'current_page'=>$requests->currentPage(),'last_page'=>$requests->lastPage(),
            ]);
        } catch(\Throwable $e){ return $this->errorResponse($e); }
    }

    /*
    |--------------------------------------------------------------------------
    | DUE THIS WEEK — Angsuran jatuh tempo minggu ini
    |--------------------------------------------------------------------------
    */
    public function dueThisWeek(Request $request): JsonResponse
    {
        try {
            $startOfWeek = Carbon::now()->startOfWeek();
            $endOfWeek   = Carbon::now()->endOfWeek();

            $installments = LoanInstallment::with(['loan.user:id,name'])
                ->whereIn('status', ['unpaid','partial','overdue'])
                ->whereBetween('due_date', [$startOfWeek->toDateString(), $endOfWeek->toDateString()])
                ->orderBy('due_date')
                ->paginate($request->get('per_page', 10));

            $items = $installments->map(fn($inst) => [
                'id'          => $inst->id,
                'loan_id'     => $inst->loan_id,
                'anggota'     => $inst->loan?->user?->name ?? '-',
                'no'          => $inst->installment_number,
                'due_date'    => Carbon::parse($inst->due_date)->format('d M Y'),
                'remaining'   => (float)$inst->getRemainingTotal(),
                'status'      => $inst->status,
                'url_show'    => "/admin/pinjaman/{$inst->loan_id}",
            ]);

            return response()->json([
                'success'=>true,'data'=>$items,
                'total'=>$installments->total(),'current_page'=>$installments->currentPage(),'last_page'=>$installments->lastPage(),
            ]);
        } catch(\Throwable $e){ return $this->errorResponse($e); }
    }

    /*
    |--------------------------------------------------------------------------
    | ALERTS — Peringatan operasional dengan URL action
    |--------------------------------------------------------------------------
    */
    public function alerts(): JsonResponse
    {
        try {
            $alerts = [];

            $dueToday = LoanInstallment::whereDate('due_date',Carbon::today())
                ->whereIn('status',['unpaid','partial'])->count();
            if($dueToday>0) $alerts[]=['type'=>'warning','icon'=>'calendar',
                'title'=>'Jatuh Tempo Hari Ini','message'=>"{$dueToday} angsuran jatuh tempo hari ini.",
                'count'=>$dueToday,'url'=>'/admin/pinjaman?status=active'];

            $overdueCount = LoanInstallment::where('status','overdue')->count();
            if($overdueCount>0) $alerts[]=['type'=>'danger','icon'=>'alert-triangle',
                'title'=>'Angsuran Overdue','message'=>"{$overdueCount} angsuran melewati jatuh tempo.",
                'count'=>$overdueCount,'url'=>'/admin/pinjaman?status=overdue'];

            $pendingLoans = Loan::where('status','pending')->count();
            if($pendingLoans>0) $alerts[]=['type'=>'info','icon'=>'clock',
                'title'=>'Persetujuan Pending','message'=>"{$pendingLoans} pinjaman menunggu persetujuan.",
                'count'=>$pendingLoans,'url'=>'/admin/pinjaman?status=pending'];

            $inactiveMembers = User::where('role','member')->where('is_active',false)->count();
            if($inactiveMembers>0) $alerts[]=['type'=>'secondary','icon'=>'user-x',
                'title'=>'Anggota Tidak Aktif','message'=>"{$inactiveMembers} anggota berstatus tidak aktif.",
                'count'=>$inactiveMembers,'url'=>'/admin/anggota?status=nonaktif'];

            // Bagi hasil belum didistribusi bulan ini
            $currentMonth = Carbon::now()->startOfMonth()->toDateString();
            $alreadyDist  = SavingProfit::where('period_start',$currentMonth)->where('status','distributed')->exists();
            $hasSukarela  = Savings::sukarela()->where('balance','>',0)->exists();
            if(!$alreadyDist && $hasSukarela) $alerts[]=['type'=>'info','icon'=>'gift',
                'title'=>'Bagi Hasil Belum Didistribusi','message'=>'Bagi hasil '.Carbon::now()->format('F Y').' belum didistribusikan.',
                'count'=>0,'url'=>'/admin/simpanan/rate'];

            if(empty($alerts)) $alerts[]=['type'=>'success','icon'=>'check-circle',
                'title'=>'Semua Berjalan Normal','message'=>'Tidak ada peringatan operasional saat ini.',
                'count'=>0,'url'=>null];

            return response()->json(['success'=>true,'data'=>$alerts]);
        } catch(\Throwable $e){ return $this->errorResponse($e); }
    }

    /*
    |--------------------------------------------------------------------------
    | AGING
    |--------------------------------------------------------------------------
    */
    public function aging(): JsonResponse
    {
        try {
            $today = Carbon::today()->toDateString();
            return response()->json(['success'=>true,'data'=>[
                '1-30 Hari'  => $this->agingSum(1,  30,  $today),
                '31-60 Hari' => $this->agingSum(31, 60,  $today),
                '61-90 Hari' => $this->agingSum(61, 90,  $today),
                '>90 Hari'   => $this->agingSum(91, 9999,$today),
            ]]);
        } catch(\Throwable $e){ return $this->errorResponse($e); }
    }

    private function agingSum(int $min, int $max, string $today): float
    {
        return (float) DB::table('loan_installments')
            ->where('status','overdue')
            ->whereBetween(DB::raw("DATEDIFF('$today', due_date)"),[$min,$max])
            ->sum(DB::raw('(principal_amount-paid_principal)+(interest_amount-paid_interest)+penalty_amount'));
    }

    private function errorResponse(\Throwable $e): JsonResponse
    {
        return response()->json([
            'success'=>false,
            'message'=>config('app.debug')?$e->getMessage():'Terjadi kesalahan server.',
        ],500);
    }
}