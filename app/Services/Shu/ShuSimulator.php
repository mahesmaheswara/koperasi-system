<?php

namespace App\Services\Shu;

use App\Models\ShuDistribution;
use App\Models\ShuPeriod;
use App\Services\ShuService;

/**
 * Simulasi skenario SHU tanpa menyimpan apa pun: salinan periode di memori
 * diberi angka skenario lalu dihitung memakai ShuService::preview (satu sumber kebenaran).
 */
class ShuSimulator
{
    public function run(ShuPeriod $period, array $in): array
    {
        $sim = $period->replicate();
        $sim->id = $period->id;
        $sim->forceFill([
            'income_interest'  => (int) ($in['income_interest']  ?? $period->income_interest),
            'income_other'     => (int) ($in['income_other']     ?? $period->income_other),
            'operational_cost' => (int) ($in['operational_cost'] ?? $period->operational_cost),
            'pct_modal'        => (float) ($in['pct_modal']      ?? $period->pct_modal),
            'pct_usaha'        => (float) ($in['pct_usaha']      ?? $period->pct_usaha),
            'pct_cadangan'     => (float) ($in['pct_cadangan']   ?? $period->pct_cadangan),
        ]);
        $pph = (float) ($in['pph_rate'] ?? config('koperasi.shu.pph_rate', 10));

        $res = ShuService::preview($sim, $pph);
        $pctSum = round($sim->pct_modal + $sim->pct_usaha + $sim->pct_cadangan, 2);

        $saved = ShuDistribution::where('shu_period_id', $period->id)->get()->keyBy('user_id');
        $items = collect($res['items'])->map(function ($i) use ($saved) {
            $old = $saved->get($i['user_id']);
            $i['saved_net'] = $old ? (int) round((float) $old->shu_net) : null;
            $i['delta_net'] = $old ? (int) $i['shu_net'] - $i['saved_net'] : null;

            return $i;
        });

        $receiving = $items->where('shu_total', '>', 0);
        $moved = $items->filter(fn ($i) => $i['delta_net'] !== null)->sortBy('delta_net')->values();

        return [
            'pct_sum'     => $pctSum,
            'valid'       => abs($pctSum - 100) < 0.005,
            'total_income'=> $res['total_income'],
            'total_shu'   => $res['total_shu'],
            'dana_modal'  => $res['dana_modal'],
            'dana_usaha'  => $res['dana_usaha'],
            'dana_cadangan' => $res['dana_cadangan'],
            'member_pool' => $res['dana_modal'] + $res['dana_usaha'],
            'sum_gross'   => (int) $res['total_shu_dibagi'],
            'sum_pph'     => (int) $res['total_pph'],
            'sum_net'     => (int) $res['total_shu_net'],
            'receiving'   => $receiving->count(),
            'avg_gross'   => $receiving->count() ? intdiv((int) $receiving->sum('shu_total'), $receiving->count()) : 0,
            'saved_sum_net' => $saved->isEmpty() ? null : (int) round((float) $saved->sum('shu_net')),
            'top'         => $items->sortByDesc('shu_total')->take(10)->values()->all(),
            'gainers'     => $moved->reverse()->take(5)->filter(fn ($i) => $i['delta_net'] > 0)->values()->all(),
            'losers'      => $moved->take(5)->filter(fn ($i) => $i['delta_net'] < 0)->values()->all(),
        ];
    }
}
