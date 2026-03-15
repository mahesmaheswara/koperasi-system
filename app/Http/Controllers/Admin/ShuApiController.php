<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShuDistribution;
use App\Models\ShuPeriod;
use App\Services\ShuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShuApiController extends Controller
{
    public function distributions(ShuPeriod $shu, Request $request): JsonResponse
    {
        try {
            $query = ShuDistribution::where('shu_period_id', $shu->id)
                ->with('user:id,name,email')
                ->orderByDesc('shu_total');

            if ($status = $request->get('status')) {
                $query->where('status', $status);
            }

            $data = $query->paginate($request->get('per_page', 15));

            $items = $data->map(fn($d) => [
                'id'             => $d->id,
                'user_id'        => $d->user_id,
                'name'           => $d->user?->name  ?? '-',
                'email'          => $d->user?->email ?? '-',
                'simpanan_total' => (float) $d->simpanan_total,
                'pinjaman_total' => (float) $d->pinjaman_total,
                'bobot_modal'    => round((float)$d->bobot_modal * 100, 4),
                'bobot_usaha'    => round((float)$d->bobot_usaha * 100, 4),
                'shu_modal'      => (float) $d->shu_modal,
                'shu_usaha'      => (float) $d->shu_usaha,
                'shu_total'      => (float) $d->shu_total,
                'status'         => $d->status,
                'paid_method'    => $d->paid_method,
                'paid_at'        => $d->paid_at?->format('d M Y'),
            ]);

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $data->total(),
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function otherIncomes(ShuPeriod $shu): JsonResponse
    {
        $incomes = $shu->otherIncomes()->with('creator:id,name')->orderByDesc('created_at')->get();
        return response()->json([
            'success' => true,
            'data'    => $incomes->map(fn($i) => [
                'id'          => $i->id,
                'description' => $i->description,
                'amount'      => (float) $i->amount,
                'created_by'  => $i->creator?->name ?? 'Admin',
                'created_at'  => $i->created_at?->format('d M Y'),
            ]),
        ]);
    }
}