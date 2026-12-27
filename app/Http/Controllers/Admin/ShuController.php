<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShuDistribution;
use App\Models\ShuOtherIncome;
use App\Models\ShuPeriod;
use App\Services\Shu\ShuInsightService;
use App\Services\Shu\ShuSimulator;
use App\Services\ShuPrintService;
use App\Services\ShuService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShuController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(): \Illuminate\View\View
    {
        $periods = ShuPeriod::orderByDesc('year')
            ->with(['creator', 'distributor'])
            ->get();

        $summary = [
            'total_periods'      => $periods->count(),
            'total_distributed'  => $periods->where('status', 'distributed')->count(),
            'latest_year'        => $periods->first()?->year ?? '-',
            'total_shu_all_time' => $periods->where('status', 'distributed')->sum('total_shu'),
        ];

        return view('admin.shu.index', compact('periods', 'summary'));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */
    public function create(): \Illuminate\View\View
    {
        $currentYear    = Carbon::now()->year;
        $incomeInterest = ShuService::getInterestIncome($currentYear);

        return view('admin.shu.create', compact('currentYear', 'incomeInterest'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE — Buat periode baru
    |--------------------------------------------------------------------------
    */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'year'             => ['required', 'integer', 'min:2020', 'max:2099', 'unique:shu_periods,year'],
            'period_start'     => ['required', 'date'],
            'period_end'       => ['required', 'date', 'after:period_start'],
            'operational_cost' => ['required', 'numeric', 'min:0'],
            'pct_modal'        => ['required', 'numeric', 'min:0', 'max:100'],
            'pct_usaha'        => ['required', 'numeric', 'min:0', 'max:100'],
            'pct_cadangan'     => ['required', 'numeric', 'min:0', 'max:100'],
            'pph_rate'         => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        $pctTotal = $request->pct_modal + $request->pct_usaha + $request->pct_cadangan;
        if (round($pctTotal, 2) > 100) {
            return response()->json([
                'success' => false,
                'message' => "Total persentase tidak boleh melebihi 100% (saat ini {$pctTotal}%).",
            ], 422);
        }

        try {
            $incomeInterest = ShuService::getInterestIncome((int) $request->year);

            $period = ShuPeriod::create([
                'year'             => $request->year,
                'period_start'     => $request->period_start,
                'period_end'       => $request->period_end,
                'income_interest'  => $incomeInterest,
                'income_other'     => 0,
                'operational_cost' => $request->operational_cost,
                'pct_modal'        => $request->pct_modal,
                'pct_usaha'        => $request->pct_usaha,
                'pct_cadangan'     => $request->pct_cadangan,
                'notes'            => $request->notes,
                'status'           => ShuPeriod::STATUS_DRAFT,
                'created_by'       => auth()->id(),
            ]);

            return response()->json([
                'success'  => true,
                'message'  => "Periode SHU {$period->year} berhasil dibuat.",
                'redirect' => route('admin.shu.show', $period),
                // Pass pph_rate ke show page via session
                'pph_rate' => (float) ($request->pph_rate ?? config('koperasi.shu.pph_rate', 10)),
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW — Detail periode SHU
    |--------------------------------------------------------------------------
    */
    public function show(ShuPeriod $shu, ShuInsightService $insight): \Illuminate\View\View
    {
        $shu->load(['otherIncomes.creator', 'distributions.user', 'creator', 'calculator', 'distributor']);

        // Hitung total PPh dari distribusi yang ada
        $totalPph    = $shu->distributions->sum('pph_amount');
        $totalShuNet = $shu->distributions->sum('shu_net');
        $pphRate     = $shu->distributions->first()?->pph_rate ?? config('koperasi.shu.pph_rate', 10);

        return view('admin.shu.show', [
            'period'      => $shu,
            'totalPph'    => $totalPph,
            'totalShuNet' => $totalShuNet,
            'pphRate'     => $pphRate,
            'insight'     => $insight->dashboard($shu),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMULATE — skenario "bagaimana jika", tidak menyimpan apa pun
    |--------------------------------------------------------------------------
    */
    public function simulate(Request $request, ShuPeriod $shu, ShuSimulator $sim): JsonResponse
    {
        $data = $request->validate([
            'income_interest'  => ['nullable', 'integer', 'min:0'],
            'income_other'     => ['nullable', 'integer', 'min:0'],
            'operational_cost' => ['nullable', 'integer', 'min:0'],
            'pct_modal'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pct_usaha'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pct_cadangan'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pph_rate'         => ['nullable', 'numeric', 'min:0', 'max:30'],
        ]);

        return response()->json(['success' => true, 'data' => $sim->run($shu, array_filter($data, fn ($v) => $v !== null))]);
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN RAT — halaman siap cetak
    |--------------------------------------------------------------------------
    */
    public function laporan(ShuPeriod $shu, ShuInsightService $insight): \Illuminate\View\View
    {
        $shu->load(['otherIncomes.creator', 'distributions.user', 'creator', 'calculator', 'distributor']);
        $phu = \App\Services\ShuService::ledgerActive() ? \App\Services\Ledger\ReportService::labaRugi($shu->year) : null;
        $neraca = \App\Services\ShuService::ledgerActive() ? \App\Services\Ledger\ReportService::neraca("{$shu->year}-12-31") : null;

        return view('admin.shu.laporan', [
            'period'  => $shu,
            'insight' => $insight->dashboard($shu),
            'phu'     => $phu,
            'neraca'  => $neraca,
            'pphRate' => $shu->distributions->first()?->pph_rate ?? config('koperasi.shu.pph_rate', 10),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ADD OTHER INCOME
    |--------------------------------------------------------------------------
    */
    public function addOtherIncome(Request $request, ShuPeriod $shu): JsonResponse
    {
        if ($shu->isDistributed()) {
            return response()->json(['success' => false, 'message' => 'Periode sudah didistribusikan.'], 422);
        }

        $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount'      => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $income = ShuOtherIncome::create([
                'shu_period_id' => $shu->id,
                'description'   => $request->description,
                'amount'        => $request->amount,
                'created_by'    => auth()->id(),
            ]);

            $totalOther = ShuOtherIncome::where('shu_period_id', $shu->id)->sum('amount');
            $shu->update(['income_other' => $totalOther]);

            return response()->json([
                'success' => true,
                'message' => 'Pendapatan lain berhasil ditambahkan.',
                'data'    => [
                    'id'          => $income->id,
                    'description' => $income->description,
                    'amount'      => (float) $income->amount,
                    'total_other' => (float) $totalOther,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE OTHER INCOME
    |--------------------------------------------------------------------------
    */
    public function deleteOtherIncome(ShuPeriod $shu, ShuOtherIncome $income): JsonResponse
    {
        if ($shu->isDistributed()) {
            return response()->json(['success' => false, 'message' => 'Periode sudah didistribusikan.'], 422);
        }

        $income->delete();

        $totalOther = ShuOtherIncome::where('shu_period_id', $shu->id)->sum('amount');
        $shu->update(['income_other' => $totalOther]);

        return response()->json(['success' => true, 'message' => 'Pendapatan dihapus.', 'total_other' => (float)$totalOther]);
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW — Simulasi kalkulasi termasuk PPh
    |--------------------------------------------------------------------------
    */
    public function preview(Request $request, ShuPeriod $shu): JsonResponse
    {
        $pphRate = (float) ($request->get('pph_rate', config('koperasi.shu.pph_rate', 10)));

        try {
            $preview = ShuService::preview($shu, $pphRate);
            return response()->json(['success' => true, 'data' => $preview]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE — Simpan hasil kalkulasi + PPh ke database
    |--------------------------------------------------------------------------
    */
    /** Isi pendapatan, biaya, dan persentase pos dari buku besar (PHU tahun periode). */
    public function syncLedger(ShuPeriod $shu): \Illuminate\Http\RedirectResponse
    {
        try {
            $r = ShuService::syncFromLedger($shu);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Diambil dari pembukuan: laba bersih Rp ' . number_format($r['laba_bersih'], 0, ',', '.')
            . ' (pendapatan Rp ' . number_format($r['income_interest'] + $r['income_other'], 0, ',', '.')
            . ', biaya Rp ' . number_format($r['operational_cost'], 0, ',', '.') . '). Lanjutkan dengan Kalkulasi SHU.');
    }

    public function calculate(Request $request, ShuPeriod $shu): JsonResponse
    {
        if ($shu->isDistributed()) {
            return response()->json(['success' => false, 'message' => 'Periode sudah didistribusikan.'], 422);
        }

        $pphRate = (float) ($request->input('pph_rate', config('koperasi.shu.pph_rate', 10)));

        try {
            $period = ShuService::calculate($shu, auth()->id(), $pphRate);

            // Hitung total PPh dari distribusi
            $totalPph    = $period->distributions()->sum('pph_amount');
            $totalShuNet = $period->distributions()->sum('shu_net');

            return response()->json([
                'success' => true,
                'message' => "Kalkulasi SHU {$period->year} berhasil. Total SHU: Rp "
                    . number_format((float)$period->total_shu, 0, ',', '.')
                    . " | PPh ({$pphRate}%): Rp " . number_format($totalPph, 0, ',', '.')
                    . " | SHU Bersih: Rp " . number_format($totalShuNet, 0, ',', '.'),
                'data' => [
                    'total_shu'    => (float) $period->total_shu,
                    'dana_modal'   => (float) $period->dana_modal,
                    'dana_usaha'   => (float) $period->dana_usaha,
                    'total_pph'    => (float) $totalPph,
                    'total_shu_net'=> (float) $totalShuNet,
                    'pph_rate'     => $pphRate,
                    'status'       => $period->status,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUTE — Bayarkan SHU (pakai shu_net, sudah dipotong PPh)
    |--------------------------------------------------------------------------
    */
    public function distribute(Request $request, ShuPeriod $shu): JsonResponse
    {
        $request->validate([
            'method' => ['required', 'in:simpanan,tunai,transfer'],
        ]);

        try {
            $result = ShuService::distribute($shu, $request->input('method'), auth()->id());

            return response()->json([
                'success' => true,
                'message' => "SHU {$result['period_year']} berhasil didistribusikan ke {$result['distributed']} anggota."
                    . " SHU Bersih: Rp " . number_format($result['total_paid'], 0, ',', '.')
                    . " | PPh dipotong: Rp " . number_format($result['total_pph'], 0, ',', '.'),
                'data' => $result,
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV — sekarang termasuk kolom PPh
    |--------------------------------------------------------------------------
    */
    public function export(ShuPeriod $shu): StreamedResponse
    {
        $filename = "shu_{$shu->year}_" . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($shu) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'No', 'Nama', 'Email',
                'Simpanan', 'Pinjaman Terbayar',
                'Bobot Modal (%)', 'Bobot Usaha (%)',
                'Jasa Modal', 'Jasa Usaha', 'Total SHU Kotor',
                'PPh Rate (%)', 'PPh Amount',
                'SHU Bersih Diterima',
                'Status', 'Metode',
            ]);

            $no = 1;
            foreach (ShuService::getExportData($shu) as $dist) {
                fputcsv($handle, [
                    $no++,
                    $dist->user?->name  ?? '-',
                    $dist->user?->email ?? '-',
                    $dist->simpanan_total,
                    $dist->pinjaman_total,
                    round((float)$dist->bobot_modal * 100, 4),
                    round((float)$dist->bobot_usaha * 100, 4),
                    $dist->shu_modal,
                    $dist->shu_usaha,
                    $dist->shu_total,
                    $dist->pph_rate,
                    $dist->pph_amount,
                    $dist->shu_net,
                    $dist->status,
                    $dist->paid_method ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /*
    |--------------------------------------------------------------------------
    | SLIP — Print slip per anggota (sekarang dengan PPh)
    |--------------------------------------------------------------------------
    */
    public function slip(ShuPeriod $shu, ShuDistribution $distribution): \Illuminate\Http\Response
    {
        if ($distribution->shu_period_id !== $shu->id) {
            abort(404);
        }

        $distribution->load(['user', 'period']);
        $html = (new ShuPrintService)->generateSlip($distribution);

        return response($html)->header('Content-Type', 'text/html');
    }
}