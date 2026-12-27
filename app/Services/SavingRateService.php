<?php

namespace App\Services;

use App\Models\SavingRate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SavingRateService
{
    /*
    |--------------------------------------------------------------------------
    | GET CURRENT RATE
    |--------------------------------------------------------------------------
    */
    public static function getCurrentRate(string $type = 'sukarela'): ?SavingRate
    {
        return SavingRate::where('saving_type', $type)
            ->where('period_start', '<=', Carbon::today())
            ->where(function ($q) {
                $q->whereNull('period_end')
                  ->orWhere('period_end', '>=', Carbon::today());
            })
            ->orderBy('period_start', 'desc')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | SET NEW RATE
    |--------------------------------------------------------------------------
    | Menutup rate aktif saat ini, lalu membuat rate baru
    */
    public static function setRate(
        float  $ratePercent,
        string $periodStart,
        string $type      = 'sukarela',
        string $notes     = null,
        ?int   $createdBy = null
    ): SavingRate {
        return DB::transaction(function () use ($ratePercent, $periodStart, $type, $notes, $createdBy) {

            $startDate = Carbon::parse($periodStart);

            // Tutup rate aktif yang ada (set period_end = sehari sebelum period_start baru)
            SavingRate::where('saving_type', $type)
                ->whereNull('period_end')
                ->update([
                    'period_end' => $startDate->copy()->subDay()->toDateString(),
                ]);

            return SavingRate::create([
                'saving_type'  => $type,
                'rate_percent' => $ratePercent,
                'period_start' => $startDate->toDateString(),
                'period_end'   => null,
                'notes'        => $notes,
                'created_by'   => $createdBy,
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | GET RATE HISTORY
    |--------------------------------------------------------------------------
    */
    public static function getRateHistory(string $type = 'sukarela')
    {
        return SavingRate::where('saving_type', $type)
            ->orderBy('period_start', 'desc')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | GET RATE FOR DATE — Rate yang berlaku pada tanggal tertentu
    |--------------------------------------------------------------------------
    */
    public static function getRateForDate(Carbon $date, string $type = 'sukarela'): ?SavingRate
    {
        return SavingRate::where('saving_type', $type)
            ->where('period_start', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('period_end')
                  ->orWhere('period_end', '>=', $date);
            })
            ->orderBy('period_start', 'desc')
            ->first();
    }
}