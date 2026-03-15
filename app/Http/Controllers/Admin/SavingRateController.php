<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SavingProfitService;
use App\Services\SavingRateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavingRateController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX — Halaman kelola rate
    |--------------------------------------------------------------------------
    */
    public function index(): \Illuminate\View\View
    {
        $currentRate = SavingRateService::getCurrentRate();
        $rateHistory = SavingRateService::getRateHistory();
        $profitSummary = SavingProfitService::getSummary();

        return view('admin.simpanan.rate', compact('currentRate', 'rateHistory', 'profitSummary'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE — Set rate baru
    |--------------------------------------------------------------------------
    */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'period_start' => ['required', 'date'],
            'notes'        => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $rate = SavingRateService::setRate(
                ratePercent:  (float) $request->rate_percent,
                periodStart:  $request->period_start,
                notes:        $request->notes,
                createdBy:    auth()->id(),
            );

            return response()->json([
                'success' => true,
                'message' => "Rate {$rate->rate_percent}%/tahun berhasil disimpan.",
                'data'    => [
                    'id'           => $rate->id,
                    'rate_percent' => $rate->rate_percent,
                    'period_start' => $rate->period_start->format('d M Y'),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW — Simulasi bagi hasil sebelum distribute
    |--------------------------------------------------------------------------
    */
    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'period_start' => ['required', 'date'],
            'custom_rate'  => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $preview = SavingProfitService::preview(
                periodStart: $request->period_start,
                customRate:  $request->custom_rate ? (float) $request->custom_rate : null,
            );

            return response()->json(['success' => true, 'data' => $preview]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUTE — Eksekusi distribusi bagi hasil
    |--------------------------------------------------------------------------
    */
    public function distribute(Request $request): JsonResponse
    {
        $request->validate([
            'period_start' => ['required', 'date'],
        ]);

        try {
            $result = SavingProfitService::distribute(
                periodStart:   $request->period_start,
                distributedBy: auth()->id(),
            );

            return response()->json([
                'success' => true,
                'message' => "Bagi hasil {$result['period_label']} berhasil didistribusikan ke {$result['distributed']} anggota.",
                'data'    => $result,
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}