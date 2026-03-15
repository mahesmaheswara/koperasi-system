<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShuDistribution;
use App\Models\ShuOtherIncome;
use App\Models\ShuPeriod;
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
        $currentYear = Carbon::now()->year;

        // Hitung bunga otomatis dari data payments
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
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        $pctTotal = $request->pct_modal + $request->pct_usaha + $request->pct_cadangan;
        if (round($pctTotal, 2) > 100) {
            return response()->json(['success' => false, 'message' => "Total persentase tidak boleh melebihi 100% (saat ini {$pctTotal}%)."], 422);
        }

        try {
            // Auto-fill bunga dari data sistem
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
    public function show(ShuPeriod $shu): \Illuminate\View\View
    {
        $shu->load(['otherIncomes.creator', 'distributions.user', 'creator', 'calculator', 'distributor']);

        return view('admin.shu.show', ['period' => $shu]);
    }

    /*
    |--------------------------------------------------------------------------
    | ADD OTHER INCOME — Tambah pendapatan lain manual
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

            // Update total income_other di period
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
    | PREVIEW — Simulasi kalkulasi sebelum final
    |--------------------------------------------------------------------------
    */
    public function preview(ShuPeriod $shu): JsonResponse
    {
        try {
            $preview = ShuService::preview($shu);
            return response()->json(['success' => true, 'data' => $preview]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE — Simpan hasil kalkulasi ke database
    |--------------------------------------------------------------------------
    */
    public function calculate(ShuPeriod $shu): JsonResponse
    {
        if ($shu->isDistributed()) {
            return response()->json(['success' => false, 'message' => 'Periode sudah didistribusikan.'], 422);
        }

        try {
            $period = ShuService::calculate($shu, auth()->id());

            return response()->json([
                'success' => true,
                'message' => "Kalkulasi SHU {$period->year} berhasil. Total SHU: Rp " . number_format((float) $period->total_shu, 0, ',', '.'),
                'data'    => [
                    'total_shu'   => (float) $period->total_shu,
                    'dana_modal'  => (float) $period->dana_modal,
                    'dana_usaha'  => (float) $period->dana_usaha,
                    'status'      => $period->status,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUTE — Bayarkan SHU ke anggota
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
                'message' => "SHU {$result['period_year']} berhasil didistribusikan ke {$result['distributed']} anggota. Total: Rp " . number_format((float) $result['total_paid'], 0, ',', '.'),
                'data'    => $result,
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV
    |--------------------------------------------------------------------------
    */
    public function export(ShuPeriod $shu): StreamedResponse
    {
        $filename = "shu_{$shu->year}_" . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($shu) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['No', 'Nama', 'Email', 'Simpanan', 'Pinjaman Terbayar', 'Bobot Modal (%)', 'Bobot Usaha (%)', 'Jasa Modal', 'Jasa Usaha', 'Total SHU', 'Status', 'Metode']);

            $no = 1;
            foreach (ShuService::getExportData($shu) as $dist) {
                fputcsv($handle, [
                    $no++,
                    $dist->user?->name ?? '-',
                    $dist->user?->email ?? '-',
                    $dist->simpanan_total,
                    $dist->pinjaman_total,
                    round($dist->bobot_modal * 100, 4),
                    round($dist->bobot_usaha * 100, 4),
                    $dist->shu_modal,
                    $dist->shu_usaha,
                    $dist->shu_total,
                    $dist->status,
                    $dist->paid_method ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /*
    |--------------------------------------------------------------------------
    | SLIP — Print slip per anggota
    |--------------------------------------------------------------------------
    */
    public function slip(ShuPeriod $shu, ShuDistribution $distribution): \Illuminate\Http\Response
    {
        if ($distribution->shu_period_id !== $shu->id) {
            abort(404);
        }

        $distribution->load(['user', 'period']);
        $html = ShuPrintService::generateSlip($distribution);

        return response($html)->header('Content-Type', 'text/html');
    }
}